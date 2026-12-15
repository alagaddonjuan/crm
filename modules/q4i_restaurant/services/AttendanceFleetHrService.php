<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/BranchFinanceService.php';

/**
 * Operational Accountability, Clock-In & Fleet Control Service:
 * - Anti-Buddy Webcam Selfie + Haversine GPS Geofence + Branch Wi-Fi IP Clock-In / Clock-Out
 * - Syncs with hr_payroll (`hrp_attendance_logs`, `hrp_ious`) when available
 * - Delivery Vehicle & Rider Dispatch Tracking + Unremitted COD Clock-Out Block
 * - Employee Queries, Strike Points (3-Strike Escalation), Right-of-Reply & Payroll Deductions
 * - Manager Void PIN Protection for cancelled/voided POS orders
 */
class AttendanceFleetHrService
{
    /** @var object */
    protected $CI;

    /** @var object */
    protected $db;

    /** @var BranchFinanceService */
    protected $branchFin;

    public function __construct($CI = null)
    {
        $this->CI        = $CI ?: get_instance();
        $this->db        = $this->CI->db;
        $this->branchFin = new BranchFinanceService($this->CI);
    }

    /* =========================================================================
     * ANTI-BUDDY CAMERA + GPS + WI-FI CLOCK-IN / CLOCK-OUT
     * ====================================================================== */

    /**
     * Haversine great-circle distance in meters between two lat/lng points.
     */
    public function calculateDistanceMeters($lat1, $lng1, $lat2, $lng2)
    {
        $earthR = 6371000.0;
        $dLat   = deg2rad((float) $lat2 - (float) $lat1);
        $dLng   = deg2rad((float) $lng2 - (float) $lng1);
        $a      = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad((float) $lat1)) * cos(deg2rad((float) $lat2))
            * sin($dLng / 2) * sin($dLng / 2);
        return round($earthR * 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a))), 2);
    }

    /**
     * Validate staff device location against branch GPS geofence OR approved Wi-Fi IP list.
     *
     * @param int         $branchId
     * @param float|null  $lat
     * @param float|null  $lng
     * @param string      $ipAddress
     * @return array ['ok' => bool, 'distance_m' => float|null, 'wifi_matched' => bool, 'reason' => string]
     */
    public function verifyBranchLocationAndWifi($branchId, $lat = null, $lng = null, $ipAddress = '')
    {
        $branch = $this->branchFin->getBranch($branchId);
        if (!$branch) {
            throw new \InvalidArgumentException('Branch not found.');
        }

        $ip          = trim((string) $ipAddress);
        $allowedIps  = array_values(array_filter(array_map('trim', explode(',', (string) ($branch->allowed_wifi_ips ?? '')))));
        $wifiMatched = ($ip !== '' && !empty($allowedIps) && in_array($ip, $allowedIps, true));

        $hasBranchGps = ($branch->latitude !== null && $branch->longitude !== null && (float) $branch->latitude != 0.0);
        $distanceM    = null;
        $gpsOk        = false;

        if ($hasBranchGps && $lat !== null && $lng !== null && $lat !== '' && $lng !== '') {
            $distanceM = $this->calculateDistanceMeters((float) $branch->latitude, (float) $branch->longitude, (float) $lat, (float) $lng);
            $radius    = max(25, (int) ($branch->geofence_meters ?? 150));
            $gpsOk     = ($distanceM <= $radius);
        }

        if ($wifiMatched || $gpsOk) {
            return ['ok' => true, 'distance_m' => $distanceM, 'wifi_matched' => $wifiMatched, 'reason' => 'verified'];
        }

        if (!$hasBranchGps && empty($allowedIps)) {
            return ['ok' => true, 'distance_m' => null, 'wifi_matched' => false, 'reason' => 'no_geofence_configured'];
        }

        $msg = 'Location Verification Failed: ';
        if ($distanceM !== null) {
            $msg .= sprintf('You are %.0fm away (allowed radius: %dm) and not on branch Wi-Fi.', $distanceM, (int) $branch->geofence_meters);
        } else {
            $msg .= 'Enable GPS or connect to approved branch Wi-Fi before clocking in.';
        }
        return ['ok' => false, 'distance_m' => $distanceM, 'wifi_matched' => false, 'reason' => $msg];
    }

    /**
     * Save webcam base64 snapshot or photo path and log verified shift Clock-In.
     *
     * @param int   $staffId
     * @param int   $branchId
     * @param array $input ['latitude', 'longitude', 'ip_address', 'photo_base64', 'photo_path', 'late_minutes']
     * @return object
     */
    public function clockIn($staffId, $branchId, array $input = [])
    {
        $staffId  = (int) $staffId;
        $branchId = (int) $branchId;
        if ($staffId <= 0 || $branchId <= 0) {
            throw new \InvalidArgumentException('Staff ID and Branch ID are required.');
        }

        $ip  = trim((string) ($input['ip_address'] ?? ($_SERVER['REMOTE_ADDR'] ?? '')));
        $lat = $input['latitude'] ?? null;
        $lng = $input['longitude'] ?? null;

        $geo = $this->verifyBranchLocationAndWifi($branchId, $lat, $lng, $ip);
        if (!$geo['ok']) {
            throw new \RuntimeException($geo['reason']);
        }

        $photoPath = trim((string) ($input['photo_path'] ?? ''));
        if ($photoPath === '' && !empty($input['photo_base64'])) {
            $photoPath = $this->storeWebcamSnapshot($staffId, (string) $input['photo_base64']);
        }
        if ($photoPath === '' && !empty($input['require_photo'])) {
            throw new \RuntimeException('Anti-Buddy Selfie required: Please capture a live camera photo to clock in.');
        }

        $p     = db_prefix();
        $today = date('Y-m-d');
        $now   = date('Y-m-d H:i:s');
        $attId = 0;

        if ($this->db->table_exists($p . 'hrp_attendance_logs')) {
            $openAtt = $this->db->where('staff_id', $staffId)
                ->where('date', $today)
                ->where('clock_out IS NULL', null)
                ->get($p . 'hrp_attendance_logs')
                ->row();
            if ($openAtt) {
                throw new \RuntimeException('You already have an active clocked-in shift today.');
            }

            $attRow = [
                'staff_id'     => $staffId,
                'date'         => $today,
                'clock_in'     => $now,
                'work_mode'    => 'Onsite',
                'status'       => ((int) ($input['late_minutes'] ?? 0) > 0) ? 'Late' : 'On Time',
                'late_minutes' => max(0, (int) ($input['late_minutes'] ?? 0)),
                'total_hours'  => 0.00,
                'notes'        => "Restaurant Branch #{$branchId} Selfie Clock-In" . ($geo['wifi_matched'] ? ' (Wi-Fi OK)' : ''),
                'ip_address'   => substr($ip, 0, 45),
                'created_at'   => $now,
            ];
            if ($lat !== null && $lat !== '' && $this->db->field_exists('latitude', $p . 'hrp_attendance_logs')) {
                $attRow['latitude'] = round((float) $lat, 8);
            }
            if ($lng !== null && $lng !== '' && $this->db->field_exists('longitude', $p . 'hrp_attendance_logs')) {
                $attRow['longitude'] = round((float) $lng, 8);
            }
            if ($geo['distance_m'] !== null && $this->db->field_exists('distance_meters', $p . 'hrp_attendance_logs')) {
                $attRow['distance_meters'] = round((float) $geo['distance_m'], 2);
            }
            $this->db->insert($p . 'hrp_attendance_logs', $attRow);
            $attId = (int) $this->db->insert_id();
        }

        $this->db->insert($p . 'q4i_rest_clocks', [
            'staff_id'          => $staffId,
            'branch_id'         => $branchId,
            'attendance_log_id' => $attId,
            'photo_path'        => $photoPath !== '' ? substr($photoPath, 0, 255) : null,
            'wifi_ip'           => substr($ip, 0, 45) ?: null,
            'geofence_ok'       => 1,
            'cod_block_checked' => 0,
            'created_at'        => $now,
        ]);

        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($p . 'q4i_rest_clocks')->row();
    }

    /**
     * Shift Clock-Out enforcing Zero-Leakage Rider COD Gate:
     * Riders with pending unremitted Cash-on-Delivery orders cannot clock out until Cashier clears COD.
     *
     * @param int  $staffId
     * @param int  $branchId
     * @return array
     */
    public function clockOut($staffId, $branchId = 0)
    {
        $staffId = (int) $staffId;
        $p       = db_prefix();

        $pendingCod = $this->getPendingRiderCod($staffId);
        if ($pendingCod['pending_balance'] > 0.01) {
            throw new \RuntimeException(
                sprintf(
                    'COD Gate Lock: Staff #%d has NGN %s in unremitted delivery Cash-on-Delivery (%d trip(s)). Settle cash with Cashier before clocking out.',
                    $staffId,
                    number_format($pendingCod['pending_balance'], 2),
                    $pendingCod['trip_count']
                )
            );
        }

        $now        = date('Y-m-d H:i:s');
        $totalHours = 0.0;
        if ($this->db->table_exists($p . 'hrp_attendance_logs')) {
            $openAtt = $this->db->where('staff_id', $staffId)
                ->where('clock_out IS NULL', null)
                ->order_by('id', 'DESC')
                ->get($p . 'hrp_attendance_logs')
                ->row();
            if ($openAtt) {
                $secs       = max(0, strtotime($now) - strtotime((string) $openAtt->clock_in));
                $totalHours = round($secs / 3600, 2);
                $this->db->where('id', (int) $openAtt->id)->update($p . 'hrp_attendance_logs', [
                    'clock_out'   => $now,
                    'total_hours' => number_format($totalHours, 2, '.', ''),
                ]);
            }
        }

        $latestClock = $this->db->where('staff_id', $staffId)
            ->order_by('id', 'DESC')
            ->get($p . 'q4i_rest_clocks')
            ->row();
        if ($latestClock) {
            $this->db->where('id', (int) $latestClock->id)->update($p . 'q4i_rest_clocks', ['cod_block_checked' => 1]);
        }

        return ['ok' => true, 'clock_out' => $now, 'total_hours' => $totalHours];
    }

    public function getRecentClocks($branchId = 0, $limit = 40)
    {
        $p = db_prefix();
        $hasStaff = $this->db->table_exists($p . 'staff');
        $cols = 'c.*, b.name AS branch_name' . ($hasStaff ? ', s.firstname, s.lastname' : '');
        $this->db->select($cols);
        $this->db->from($p . 'q4i_rest_clocks AS c');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = c.branch_id', 'left');
        if ($hasStaff) {
            $this->db->join($p . 'staff AS s', 's.staffid = c.staff_id', 'left');
        }
        if ($branchId > 0) {
            $this->db->where('c.branch_id', (int) $branchId);
        }
        return $this->db->order_by('c.id', 'DESC')->limit((int) $limit)->get()->result();
    }

    protected function storeWebcamSnapshot($staffId, $base64Data)
    {
        if (preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/is', trim($base64Data), $m)) {
            $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
            $bin = base64_decode($m[2]);
            if ($bin !== false && strlen($bin) > 50) {
                $dir   = q4i_restaurant_upload_path('clocks');
                $fname = 'clock-' . date('YmdHis') . '-' . (int) $staffId . '.' . $ext;
                file_put_contents($dir . $fname, $bin);
                return ltrim(str_ireplace(str_replace('\\', '/', FCPATH), '', $dir . $fname), '/');
            }
        }
        return '';
    }

    /* =========================================================================
     * RIDER FLEET & ZERO-LEAKAGE COD REMITTANCE GATE
     * ====================================================================== */

    public function saveVehicle(array $data)
    {
        $plate = strtoupper(trim((string) ($data['plate_or_code'] ?? '')));
        if ($plate === '') {
            throw new \InvalidArgumentException('Vehicle plate or bike code is required.');
        }
        $p   = db_prefix();
        $id  = (int) ($data['id'] ?? 0);
        $row = [
            'branch_id'           => (int) ($data['branch_id'] ?? 0),
            'plate_or_code'       => substr($plate, 0, 50),
            'fleet_type'          => in_array(($data['fleet_type'] ?? ''), ['internal_bike', 'internal_car', 'third_party_rider'], true)
                ? $data['fleet_type'] : 'internal_bike',
            'rider_staff_id'      => (int) ($data['rider_staff_id'] ?? 0),
            'fuel_and_repair_mtd' => number_format(max(0.0, (float) ($data['fuel_and_repair_mtd'] ?? 0)), 2, '.', ''),
            'is_active'           => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ];

        $tbl = $p . 'q4i_rest_vehicles';
        if ($id > 0) {
            $this->db->where('id', $id)->update($tbl, $row);
        } else {
            $this->db->insert($tbl, $row);
            $id = (int) $this->db->insert_id();
        }
        return $this->db->where('id', $id)->get($tbl)->row();
    }

    public function getVehicles($branchId = 0)
    {
        $p = db_prefix();
        if ($branchId > 0) {
            $this->db->where('branch_id', (int) $branchId);
        }
        return $this->db->order_by('id', 'DESC')->get($p . 'q4i_rest_vehicles')->result();
    }

    public function dispatchOrder($orderId, array $data)
    {
        $orderId   = (int) $orderId;
        $vehicleId = (int) ($data['vehicle_id'] ?? 0);
        $riderId   = (int) ($data['rider_staff_id'] ?? 0);
        $branchId  = (int) ($data['branch_id'] ?? 0);
        $codExp    = max(0.0, round((float) ($data['cod_expected'] ?? 0), 2));
        $delivFee  = max(0.0, round((float) ($data['delivery_fee'] ?? 0), 2));

        if ($orderId <= 0 || $riderId <= 0) {
            throw new \InvalidArgumentException('Order ID and Rider Staff ID are required for dispatch.');
        }

        $p = db_prefix();
        $this->db->insert($p . 'q4i_rest_dispatch', [
            'order_id'       => $orderId,
            'branch_id'      => $branchId,
            'vehicle_id'     => $vehicleId,
            'rider_staff_id' => $riderId,
            'delivery_fee'   => number_format($delivFee, 2, '.', ''),
            'cod_expected'   => number_format($codExp, 2, '.', ''),
            'cod_remitted'   => '0.00',
            'cod_status'     => $codExp > 0 ? 'pending_remittance' : 'na',
            'dispatched_at'  => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insert_id();
        return $this->db->where('id', $id)->get($p . 'q4i_rest_dispatch')->row();
    }

    public function getPendingRiderCod($riderStaffId)
    {
        $rows = $this->db->where('rider_staff_id', (int) $riderStaffId)
            ->where('cod_status', 'pending_remittance')
            ->get(db_prefix() . 'q4i_rest_dispatch')
            ->result();

        $pending = 0.0;
        foreach ($rows as $r) {
            $pending = round($pending + max(0.0, (float) $r->cod_expected - (float) $r->cod_remitted), 2);
        }
        return ['trip_count' => count($rows), 'pending_balance' => $pending, 'trips' => $rows];
    }

    /**
     * Cashier settles Rider COD remittance. Any short remittance (< expected)
     * automatically opens an HR Shortage Deduction + hrp_ious record against the rider.
     *
     * @param int   $dispatchId
     * @param float $remittedAmount
     * @param int   $settledBy
     * @return object
     */
    public function settleRiderCod($dispatchId, $remittedAmount, $settledBy = 0)
    {
        $p    = db_prefix();
        $tbl  = $p . 'q4i_rest_dispatch';
        $trip = $this->db->where('id', (int) $dispatchId)->get($tbl)->row();
        if (!$trip) {
            throw new \InvalidArgumentException('Dispatch trip not found.');
        }

        if ($settledBy <= 0 && function_exists('get_staff_user_id')) {
            $settledBy = (int) get_staff_user_id();
        }
        $remitted = max(0.0, round((float) $remittedAmount, 2));
        $expected = round((float) $trip->cod_expected, 2);
        $shortage = round($expected - $remitted, 2);
        $now      = date('Y-m-d H:i:s');

        $nextStatus = ($shortage > 0.01) ? 'shortage' : 'settled';
        $this->db->where('id', (int) $trip->id)->update($tbl, [
            'cod_remitted' => number_format($remitted, 2, '.', ''),
            'cod_status'   => $nextStatus,
            'settled_by'   => $settledBy,
            'delivered_at' => $now,
        ]);

        if ($shortage > 0.01) {
            $this->issueHrRecord((int) $trip->rider_staff_id, (int) $trip->branch_id, [
                'record_type'      => 'cod_shortage',
                'reason'           => sprintf('Rider COD short remittance on Order #%d (Expected %s, Remitted %s)', (int) $trip->order_id, number_format($expected, 2), number_format($remitted, 2)),
                'deduction_amount' => $shortage,
                'strike_points'    => 2,
            ]);
        }

        return $this->db->where('id', (int) $trip->id)->get($tbl)->row();
    }

    public function getDispatches($limit = 60)
    {
        $p = db_prefix();
        $this->db->select('d.*, v.plate_or_code, b.name AS branch_name');
        $this->db->from($p . 'q4i_rest_dispatch AS d');
        $this->db->join($p . 'q4i_rest_vehicles AS v', 'v.id = d.vehicle_id', 'left');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = d.branch_id', 'left');
        return $this->db->order_by('d.id', 'DESC')->limit((int) $limit)->get()->result();
    }

    /* =========================================================================
     * EMPLOYEE QUERIES, STRIKE POINTS & PAYROLL DEDUCTIONS (hrp_ious LINK)
     * ====================================================================== */

    public function issueHrRecord($staffId, $branchId, array $data)
    {
        $staffId   = (int) $staffId;
        $branchId  = (int) $branchId;
        $reason    = trim((string) ($data['reason'] ?? ''));
        $recType   = trim((string) ($data['record_type'] ?? 'query')) ?: 'query';
        $deduction = max(0.0, round((float) ($data['deduction_amount'] ?? 0), 2));
        $strikes   = max(0, (int) ($data['strike_points'] ?? 0));

        if ($staffId <= 0 || $reason === '') {
            throw new \InvalidArgumentException('Staff ID and disciplinary/deduction reason are required.');
        }

        $p      = db_prefix();
        $now    = date('Y-m-d H:i:s');
        $iouId  = 0;

        if ($deduction > 0 && $this->db->table_exists($p . 'hrp_ious')) {
            $this->db->insert($p . 'hrp_ious', [
                'staff_id'           => $staffId,
                'department_id'      => 0,
                'monthly_salary'     => 0.00,
                'max_allowed_amount' => $deduction,
                'amount_requested'   => $deduction,
                'amount_approved'    => $deduction,
                'repayment_months'   => 1,
                'monthly_deduction'  => $deduction,
                'reason'             => strtoupper($recType) . ': ' . $reason,
                'application_date'   => date('Y-m-d'),
                'status'             => 'disbursed',
                'amount_repaid'      => 0.00,
                'outstanding_balance'=> $deduction,
                'created_at'         => $now,
            ]);
            $iouId = (int) $this->db->insert_id();
        }

        $this->db->insert($p . 'q4i_rest_hr_strikes', [
            'staff_id'         => $staffId,
            'branch_id'        => $branchId,
            'record_type'      => substr($recType, 0, 25),
            'reason'           => $reason,
            'deduction_amount' => number_format($deduction, 2, '.', ''),
            'hrp_iou_id'       => $iouId,
            'strike_points'    => $strikes,
            'status'           => 'open',
            'created_at'       => $now,
        ]);
        $recId = (int) $this->db->insert_id();

        $rec = $this->db->where('id', $recId)->get($p . 'q4i_rest_hr_strikes')->row();
        if ($rec) {
            $rec->cumulative_strikes = $this->getStaffStrikeTotal($staffId);
            $rec->escalation_alert   = ($rec->cumulative_strikes >= 3);
        }
        return $rec;
    }

    public function submitStaffReply($recordId, $staffId, $replyText)
    {
        $p   = db_prefix();
        $tbl = $p . 'q4i_rest_hr_strikes';
        $rec = $this->db->where('id', (int) $recordId)->get($tbl)->row();
        if (!$rec) {
            throw new \InvalidArgumentException('HR query/strike record not found.');
        }
        if ((int) $rec->staff_id !== (int) $staffId && (!function_exists('is_admin') || !is_admin())) {
            throw new \RuntimeException('Only the queried staff member can submit an explanation.');
        }

        $this->db->where('id', (int) $rec->id)->update($tbl, [
            'staff_reply' => trim((string) $replyText),
            'status'      => 'acknowledged',
        ]);
        return $this->db->where('id', (int) $rec->id)->get($tbl)->row();
    }

    public function getStaffStrikeTotal($staffId)
    {
        $row = $this->db->select('COALESCE(SUM(strike_points), 0) AS total_strikes', false)
            ->where('staff_id', (int) $staffId)
            ->where('status !=', 'dismissed')
            ->get(db_prefix() . 'q4i_rest_hr_strikes')
            ->row();
        return (int) ($row->total_strikes ?? 0);
    }

    public function getHrRecords($branchId = 0, $limit = 60)
    {
        $p        = db_prefix();
        $hasStaff = $this->db->table_exists($p . 'staff');
        $cols     = 'h.*, b.name AS branch_name' . ($hasStaff ? ', s.firstname, s.lastname' : '');
        $this->db->select($cols);
        $this->db->from($p . 'q4i_rest_hr_strikes AS h');
        $this->db->join($p . 'q4i_rest_branches AS b', 'b.id = h.branch_id', 'left');
        if ($hasStaff) {
            $this->db->join($p . 'staff AS s', 's.staffid = h.staff_id', 'left');
        }
        if ($branchId > 0) {
            $this->db->where('h.branch_id', (int) $branchId);
        }
        return $this->db->order_by('h.id', 'DESC')->limit((int) $limit)->get()->result();
    }

    /* =========================================================================
     * MANAGER VOID PIN GATE FOR CANCELLED / VOIDED POS ORDERS
     * ====================================================================== */

    /**
     * Authorize and void an order only after verifying Manager Void PIN & recording reason.
     *
     * @param int    $orderId
     * @param string $suppliedPin
     * @param string $reason
     * @param int    $managerStaffId
     * @return object
     */
    public function voidOrderWithPin($orderId, $suppliedPin, $reason, $managerStaffId = 0)
    {
        $configuredPin = trim((string) (function_exists('get_option') ? get_option('q4i_rest_void_pin') : ''));
        if ($configuredPin === '') {
            throw new \RuntimeException('Manager Void PIN is not configured yet. Set it in Restaurant Setup.');
        }
        if (!hash_equals($configuredPin, trim((string) $suppliedPin))) {
            throw new \RuntimeException('Invalid Manager Void PIN. Order cancellation blocked.');
        }
        $reason = trim((string) $reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Void reason is mandatory for audit compliance.');
        }
        if ($managerStaffId <= 0 && function_exists('get_staff_user_id')) {
            $managerStaffId = (int) get_staff_user_id();
        }

        $p     = db_prefix();
        $order = $this->db->where('id', (int) $orderId)->get($p . 'q4i_rest_orders')->row();
        if (!$order) {
            throw new \InvalidArgumentException('Order not found.');
        }

        $this->db->where('id', (int) $orderId)->update($p . 'q4i_rest_orders', [
            'status'           => 'cancelled',
            'void_reason'      => substr($reason, 0, 255),
            'void_approved_by' => $managerStaffId,
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);
        if ($this->db->table_exists($p . 'q4i_rest_order_items')) {
            $this->db->where('order_id', (int) $orderId)->update($p . 'q4i_rest_order_items', [
                'kds_status' => 'cancelled',
            ]);
        }

        return $this->db->where('id', (int) $orderId)->get($p . 'q4i_rest_orders')->row();
    }
}

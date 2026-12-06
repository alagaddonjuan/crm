<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Q4i_hotel_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('q4i_hotel/q4i_hotel');
        $this->ensure_schema();
    }

    public function ensure_schema()
    {
        $p = db_prefix();
        if (
            get_option('q4i_hotel_db_version') === Q4I_HOTEL_DB_VERSION &&
            $this->db->table_exists($p . 'q4i_htl_reservations')
        ) {
            return;
        }
        q4i_hotel_install_schema($this);
        q4i_hotel_seed_defaults($this);
    }

    /* =========================================================================
     * ROOM TYPES, UNITS & AVAILABILITY TAPE CHART
     * ====================================================================== */

    public function get_room_types($activeOnly = false)
    {
        $p = db_prefix();
        if ($activeOnly) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('base_rate', 'ASC')->order_by('id', 'ASC');
        $types = $this->db->get($p . 'q4i_htl_room_types')->result();

        foreach ($types as $tp) {
            $tp->image_url = !empty($tp->image) ? q4i_hotel_upload_url($tp->image, 'rooms') : '';
            $tp->amenities = !empty($tp->amenities_json) ? (json_decode($tp->amenities_json, true) ?: []) : [];
            $tp->total_units = (int) $this->db
                ->where('room_type_id', (int) $tp->id)
                ->where('occupancy_status !=', 'maintenance')
                ->count_all_results($p . 'q4i_htl_rooms');
        }
        return $types;
    }

    public function save_room_type(array $data, $uploadedImage = null)
    {
        $id   = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Room category / unit type name is required.');
        }

        $amenities = [];
        if (!empty($data['amenities'])) {
            $amenities = is_array($data['amenities'])
                ? array_values(array_filter(array_map('trim', $data['amenities'])))
                : array_values(array_filter(array_map('trim', explode(',', (string) $data['amenities']))));
        }

        $payload = [
            'name'            => $name,
            'description'     => trim((string) ($data['description'] ?? '')),
            'base_rate'       => max(0.0, round((float) ($data['base_rate'] ?? 0), 2)),
            'weekend_rate'    => isset($data['weekend_rate']) && $data['weekend_rate'] !== '' ? round((float) $data['weekend_rate'], 2) : null,
            'cleaning_fee'    => max(0.0, round((float) ($data['cleaning_fee'] ?? 0), 2)),
            'caution_deposit' => max(0.0, round((float) ($data['caution_deposit'] ?? 0), 2)),
            'max_guests'      => max(1, (int) ($data['max_guests'] ?? 2)),
            'amenities_json'  => json_encode($amenities),
            'is_active'       => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ];
        if ($uploadedImage) {
            $payload['image'] = $uploadedImage;
        }

        $tbl = db_prefix() . 'q4i_htl_room_types';
        if ($id > 0) {
            $this->db->where('id', $id)->update($tbl, $payload);
            return $id;
        }

        $payload['slug']       = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-')) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($tbl, $payload);
        return (int) $this->db->insert_id();
    }

    public function get_rooms($roomTypeId = 0)
    {
        $p = db_prefix();
        $this->db->select('r.*, rt.name AS type_name, rt.base_rate, rt.weekend_rate, rt.max_guests');
        $this->db->from($p . 'q4i_htl_rooms AS r');
        $this->db->join($p . 'q4i_htl_room_types AS rt', 'rt.id = r.room_type_id', 'left');
        if ($roomTypeId > 0) {
            $this->db->where('r.room_type_id', (int) $roomTypeId);
        }
        $this->db->order_by('r.room_number', 'ASC');
        $rooms = $this->db->get()->result();

        $activeStays = $this->db
            ->select('id, res_code, room_id, guest_name, check_in_date, check_out_date, status, total_bill, paid_amount')
            ->where('room_id >', 0)
            ->where('status', 'checked_in')
            ->get($p . 'q4i_htl_reservations')
            ->result();

        $stayByRoom = [];
        foreach ($activeStays as $s) {
            $stayByRoom[(int) $s->room_id] = $s;
        }
        foreach ($rooms as $rm) {
            $rm->active_stay = $stayByRoom[(int) $rm->id] ?? null;
        }
        return $rooms;
    }

    public function save_room(array $data)
    {
        $id     = (int) ($data['id'] ?? 0);
        $number = strtoupper(trim((string) ($data['room_number'] ?? '')));
        if ($number === '') {
            throw new \InvalidArgumentException('Room / unit number is required.');
        }

        $rawOcc = (string) ($data['occupancy_status'] ?? 'available');
        $occ    = in_array($rawOcc, ['available', 'occupied', 'reserved', 'maintenance'], true) ? $rawOcc : 'available';
        $rawHk  = (string) ($data['housekeeping_status'] ?? 'clean');
        $hk     = in_array($rawHk, ['clean', 'dirty', 'inspecting', 'out_of_order'], true) ? $rawHk : 'clean';

        $payload = [
            'room_type_id'        => (int) ($data['room_type_id'] ?? 0),
            'room_number'         => $number,
            'floor_label'         => trim((string) ($data['floor_label'] ?? '1st Floor')) ?: '1st Floor',
            'wifi_ssid'           => trim((string) ($data['wifi_ssid'] ?? '')),
            'wifi_password'       => trim((string) ($data['wifi_password'] ?? '')),
            'door_code'           => trim((string) ($data['door_code'] ?? '')),
            'occupancy_status'    => $occ,
            'housekeeping_status' => $hk,
            'notes'               => trim((string) ($data['notes'] ?? '')),
        ];

        $tbl = db_prefix() . 'q4i_htl_rooms';
        if ($id > 0) {
            $this->db->where('id', $id)->update($tbl, $payload);
            return $id;
        }
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($tbl, $payload);
        return (int) $this->db->insert_id();
    }

    /**
     * Strict room overlap guard across pending_payment, confirmed, and checked_in bookings.
     *
     * @param int $roomId
     * @param string $checkIn Y-m-d
     * @param string $checkOut Y-m-d
     * @param int $excludeResId
     * @return bool
     */
    public function is_room_available($roomId, $checkIn, $checkOut, $excludeResId = 0)
    {
        $p      = db_prefix();
        $roomId = (int) $roomId;
        if ($roomId <= 0) {
            return false;
        }

        $room = $this->db->where('id', $roomId)->get($p . 'q4i_htl_rooms')->row();
        if (!$room || $room->occupancy_status === 'maintenance' || $room->housekeeping_status === 'out_of_order') {
            return false;
        }

        $this->db->where('room_id', $roomId);
        $this->db->where_in('status', ['pending_payment', 'confirmed', 'checked_in']);
        $this->db->where('check_in_date <', $checkOut);
        $this->db->where('check_out_date >', $checkIn);
        if ($excludeResId > 0) {
            $this->db->where('id !=', (int) $excludeResId);
        }

        return (int) $this->db->count_all_results($p . 'q4i_htl_reservations') === 0;
    }

    public function get_available_rooms($roomTypeId, $checkIn, $checkOut, $excludeResId = 0)
    {
        $p = db_prefix();
        $this->db->where('room_type_id', (int) $roomTypeId);
        $this->db->where('occupancy_status !=', 'maintenance');
        $this->db->order_by('room_number', 'ASC');
        $candidates = $this->db->get($p . 'q4i_htl_rooms')->result();

        $free = [];
        foreach ($candidates as $rm) {
            if ($this->is_room_available((int) $rm->id, $checkIn, $checkOut, $excludeResId)) {
                $free[] = $rm;
            }
        }
        return $free;
    }

    /**
     * Build Front Desk Visual Tape Chart matrix over a 10-day window.
     *
     * @param string $startDate Y-m-d
     * @param int $days
     * @return array
     */
    public function get_tape_chart_data($startDate, $days = 10)
    {
        $p      = db_prefix();
        $start  = new \DateTime(date('Y-m-d', strtotime($startDate)));
        $dates  = [];
        $cursor = clone $start;
        for ($i = 0; $i < $days; $i++) {
            $dates[] = $cursor->format('Y-m-d');
            $cursor->modify('+1 day');
        }
        $endDate = $cursor->format('Y-m-d');

        $rooms = $this->get_rooms();
        $bookings = $this->db
            ->where('room_id >', 0)
            ->where_in('status', ['pending_payment', 'confirmed', 'checked_in'])
            ->where('check_in_date <', $endDate)
            ->where('check_out_date >', $dates[0])
            ->get($p . 'q4i_htl_reservations')
            ->result();

        $grid = [];
        foreach ($rooms as $rm) {
            $grid[(int) $rm->id] = [];
            foreach ($dates as $d) {
                $grid[(int) $rm->id][$d] = null;
            }
        }
        foreach ($bookings as $bk) {
            $rid = (int) $bk->room_id;
            if (!isset($grid[$rid])) {
                continue;
            }
            foreach ($dates as $d) {
                if ($d >= $bk->check_in_date && $d < $bk->check_out_date) {
                    $grid[$rid][$d] = $bk;
                }
            }
        }

        return ['dates' => $dates, 'rooms' => $rooms, 'grid' => $grid];
    }

    /* =========================================================================
     * RESERVATIONS, CHECK-IN, CHECK-OUT & FOLIO ENGINE
     * ====================================================================== */

    public function create_reservation(array $payload)
    {
        $p        = db_prefix();
        $settings = q4i_hotel_get_settings();
        $guest    = trim((string) ($payload['guest_name'] ?? ''));
        if ($guest === '') {
            throw new \InvalidArgumentException('Guest name is required.');
        }

        $roomTypeId = (int) ($payload['room_type_id'] ?? 0);
        $roomId     = (int) ($payload['room_id'] ?? 0);
        if ($roomId > 0 && $roomTypeId === 0) {
            $rRow = $this->db->where('id', $roomId)->get($p . 'q4i_htl_rooms')->row();
            $roomTypeId = $rRow ? (int) $rRow->room_type_id : 0;
        }

        $roomType = $this->db->where('id', $roomTypeId)->get($p . 'q4i_htl_room_types')->row();
        if (!$roomType) {
            throw new \RuntimeException('Selected room type does not exist.');
        }

        $checkIn  = date('Y-m-d', strtotime((string) ($payload['check_in_date'] ?? date('Y-m-d'))));
        $checkOut = date('Y-m-d', strtotime((string) ($payload['check_out_date'] ?? date('Y-m-d', strtotime('+1 day')))));

        if ($roomId > 0) {
            if (!$this->is_room_available($roomId, $checkIn, $checkOut)) {
                throw new \RuntimeException('Selected room is already booked or unavailable for those dates.');
            }
        } else {
            $freeRooms = $this->get_available_rooms($roomTypeId, $checkIn, $checkOut);
            if (empty($freeRooms)) {
                throw new \RuntimeException('No units of ' . $roomType->name . ' are available for those dates.');
            }
            $roomId = (int) $freeRooms[0]->id;
        }

        $pricing = q4i_hotel_compute_stay_pricing(
            $checkIn,
            $checkOut,
            (float) $roomType->base_rate,
            $roomType->weekend_rate !== null ? (float) $roomType->weekend_rate : null,
            $settings['weekend_multiplier_pct']
        );

        $cleaningFee = isset($payload['cleaning_fee']) && $payload['cleaning_fee'] !== ''
            ? max(0.0, (float) $payload['cleaning_fee'])
            : ((float) $roomType->cleaning_fee > 0 ? (float) $roomType->cleaning_fee : $settings['default_cleaning_fee']);

        $cautionDeposit = isset($payload['caution_deposit']) && $payload['caution_deposit'] !== ''
            ? max(0.0, (float) $payload['caution_deposit'])
            : ((float) $roomType->caution_deposit > 0 ? (float) $roomType->caution_deposit : ($settings['require_caution_deposit'] ? $settings['default_caution_deposit'] : 0.0));

        $rawSource = (string) ($payload['booking_source'] ?? 'front_desk');
        $source    = in_array($rawSource, ['front_desk', 'online_booking', 'walk_in', 'corporate', 'booking_com', 'airbnb'], true) ? $rawSource : 'front_desk';

        $requirePayNow = !empty($payload['require_online_payment']);
        $status        = $requirePayNow ? 'pending_payment' : 'confirmed';
        $resCode       = 'Q4H-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $resToken      = bin2hex(random_bytes(16));
        $now           = date('Y-m-d H:i:s');
        $staffId       = function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0;

        $this->db->insert($p . 'q4i_htl_reservations', [
            'res_code'         => $resCode,
            'res_token'        => $resToken,
            'room_type_id'     => $roomTypeId,
            'room_id'          => $roomId,
            'clientid'         => (int) ($payload['clientid'] ?? 0),
            'booking_source'   => $source,
            'guest_name'       => $guest,
            'guest_phone'      => trim((string) ($payload['guest_phone'] ?? '')),
            'guest_email'      => trim((string) ($payload['guest_email'] ?? '')),
            'adults'           => max(1, (int) ($payload['adults'] ?? 1)),
            'children'         => max(0, (int) ($payload['children'] ?? 0)),
            'check_in_date'    => $checkIn,
            'check_out_date'   => $checkOut,
            'nights'           => $pricing['nights'],
            'nightly_rate_avg' => $pricing['nightly_rate_avg'],
            'room_total'       => $pricing['room_total'],
            'cleaning_fee'     => $cleaningFee,
            'caution_deposit'  => $cautionDeposit,
            'caution_status'   => $cautionDeposit > 0 ? 'pending' : 'none',
            'vat_percent'      => $settings['vat_pct'],
            'status'           => $status,
            'payment_status'   => 'unpaid',
            'special_requests' => trim((string) ($payload['special_requests'] ?? '')),
            'created_by'       => $staffId,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $resId = (int) $this->db->insert_id();

        // Post nightly room charges & cleaning fee into Folio
        foreach ($pricing['breakdown'] as $night) {
            $this->db->insert($p . 'q4i_htl_folio_items', [
                'reservation_id' => $resId,
                'charge_type'    => 'room_night',
                'description'    => $roomType->name . ' — Night ' . $night['date'] . ($night['is_weekend'] ? ' (Weekend)' : ''),
                'qty'            => 1,
                'unit_price'     => $night['rate'],
                'line_total'     => $night['rate'],
                'charge_date'    => $night['date'],
                'posted_by'      => $staffId,
                'created_at'     => $now,
            ]);
        }

        if ($cleaningFee > 0) {
            $this->db->insert($p . 'q4i_htl_folio_items', [
                'reservation_id' => $resId,
                'charge_type'    => 'cleaning_fee',
                'description'    => 'Apartment / Turnover Cleaning Fee',
                'qty'            => 1,
                'unit_price'     => $cleaningFee,
                'line_total'     => $cleaningFee,
                'charge_date'    => $checkIn,
                'posted_by'      => $staffId,
                'created_at'     => $now,
            ]);
        }

        $this->recalculate_reservation($resId);

        if ($requirePayNow) {
            $this->sync_perfex_invoice($resId);
        }

        if (!empty($payload['immediate_checkin'])) {
            return $this->check_in($resId, $roomId, $payload);
        }

        return $this->get_reservation($resId);
    }

    public function add_folio_charge($resId, array $data)
    {
        $res = $this->get_reservation((int) $resId);
        if (!$res || in_array($res->status, ['cancelled', 'checked_out'], true)) {
            throw new \RuntimeException('Reservation folio is not active for charges.');
        }

        $sourceRef = trim((string) ($data['source_ref'] ?? ''));
        $p = db_prefix();
        if ($sourceRef !== '') {
            $exists = $this->db->where('reservation_id', (int) $resId)->where('source_ref', $sourceRef)->count_all_results($p . 'q4i_htl_folio_items') > 0;
            if ($exists) {
                return $res;
            }
        }

        $desc = trim((string) ($data['description'] ?? ''));
        if ($desc === '') {
            throw new \InvalidArgumentException('Charge description is required.');
        }

        $qty   = max(0.01, (float) ($data['qty'] ?? 1));
        $unit  = (float) ($data['unit_price'] ?? 0);
        $rawCt = (string) ($data['charge_type'] ?? 'minibar');
        $type  = in_array($rawCt, ['room_night', 'cleaning_fee', 'minibar', 'laundry', 'restaurant_pos', 'lounge_tab', 'airport_pickup', 'late_checkout', 'damage_fee', 'discount'], true) ? $rawCt : 'minibar';
        if ($type === 'discount' && $unit > 0) {
            $unit = -$unit;
        }
        $lineTotal = round($qty * $unit, 2);

        $this->db->insert($p . 'q4i_htl_folio_items', [
            'reservation_id' => (int) $resId,
            'charge_type'    => $type,
            'source_ref'     => $sourceRef ?: null,
            'description'    => $desc,
            'qty'            => $qty,
            'unit_price'     => $unit,
            'line_total'     => $lineTotal,
            'charge_date'    => date('Y-m-d'),
            'posted_by'      => function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        return $this->recalculate_reservation((int) $resId);
    }

    public function recalculate_reservation($resId)
    {
        $resId = (int) $resId;
        $p     = db_prefix();
        $res   = $this->db->where('id', $resId)->get($p . 'q4i_htl_reservations')->row();
        if (!$res) {
            return null;
        }

        $items = $this->db->where('reservation_id', $resId)->get($p . 'q4i_htl_folio_items')->result();
        $roomTotal = 0.0;
        $cleanTotal = 0.0;
        $extrasTotal = 0.0;

        foreach ($items as $it) {
            if ($it->charge_type === 'room_night') {
                $roomTotal += (float) $it->line_total;
            } elseif ($it->charge_type === 'cleaning_fee') {
                $cleanTotal += (float) $it->line_total;
            } else {
                $extrasTotal += (float) $it->line_total;
            }
        }

        $taxableSub = max(0.0, round($roomTotal + $cleanTotal + $extrasTotal, 2));
        $vatAmt     = round($taxableSub * ((float) $res->vat_percent / 100), 2);
        $totalBill  = round($taxableSub + $vatAmt, 2);

        $folioPaidRow = $this->db
            ->select_sum('amount')
            ->where('reservation_id', $resId)
            ->where_in('payment_type', ['folio_payment', 'booking_deposit'])
            ->get($p . 'q4i_htl_payments')
            ->row();
        $paidAmount = round((float) ($folioPaidRow->amount ?? 0), 2);

        $payStatus = 'unpaid';
        if ($paidAmount >= $totalBill && $totalBill > 0) {
            $payStatus = 'paid';
        } elseif ($paidAmount > 0) {
            $payStatus = 'deposit_paid';
        }

        $this->db->where('id', $resId)->update($p . 'q4i_htl_reservations', [
            'room_total'     => round($roomTotal, 2),
            'cleaning_fee'   => round($cleanTotal, 2),
            'extras_total'   => round($extrasTotal, 2),
            'vat_amount'     => $vatAmt,
            'total_bill'     => $totalBill,
            'paid_amount'    => $paidAmount,
            'payment_status' => $payStatus,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        return $this->get_reservation($resId);
    }

    public function check_in($resId, $roomId = 0, array $idData = [], $uploadedIdFile = null)
    {
        $res = $this->get_reservation((int) $resId);
        if (!$res || in_array($res->status, ['cancelled', 'checked_out', 'no_show'], true)) {
            throw new \RuntimeException('Reservation cannot be checked in.');
        }

        $targetRoomId = (int) ($roomId ?: $res->room_id);
        if ($targetRoomId <= 0 || !$this->is_room_available($targetRoomId, $res->check_in_date, $res->check_out_date, (int) $res->id)) {
            throw new \RuntimeException('Assigned room is unavailable or has an overlapping stay.');
        }

        $p = db_prefix();
        $now = date('Y-m-d H:i:s');
        $upd = [
            'room_id'              => $targetRoomId,
            'status'               => 'checked_in',
            'actual_checked_in_at' => $now,
            'updated_at'           => $now,
        ];
        if (!empty($idData['guest_id_type'])) {
            $upd['guest_id_type'] = trim((string) $idData['guest_id_type']);
        }
        if (!empty($idData['guest_id_number'])) {
            $upd['guest_id_number'] = trim((string) $idData['guest_id_number']);
        }
        if ($uploadedIdFile) {
            $upd['guest_id_image'] = $uploadedIdFile;
        }

        $this->db->where('id', (int) $res->id)->update($p . 'q4i_htl_reservations', $upd);
        $this->db->where('id', $targetRoomId)->update($p . 'q4i_htl_rooms', ['occupancy_status' => 'occupied']);

        return $this->get_reservation((int) $res->id);
    }

    public function check_out($resId, $allowUnpaid = false)
    {
        $res = $this->get_reservation((int) $resId);
        if (!$res || $res->status !== 'checked_in') {
            throw new \RuntimeException('Only checked-in reservations can check out.');
        }
        if (!$allowUnpaid && $res->balance_due > 0.01) {
            throw new \RuntimeException('Guest folio has an unpaid balance of ' . q4i_hotel_money($res->balance_due) . '. Settle folio before checkout.');
        }

        $p   = db_prefix();
        $now = date('Y-m-d H:i:s');
        $this->db->where('id', (int) $res->id)->update($p . 'q4i_htl_reservations', [
            'status'                => 'checked_out',
            'actual_checked_out_at' => $now,
            'updated_at'            => $now,
        ]);

        if ((int) $res->room_id > 0) {
            $this->db->where('id', (int) $res->room_id)->update($p . 'q4i_htl_rooms', [
                'occupancy_status'    => 'available',
                'housekeeping_status' => 'dirty',
            ]);

            $this->db->insert($p . 'q4i_htl_housekeeping_logs', [
                'room_id'    => (int) $res->room_id,
                'task_type'  => 'turnover',
                'status'     => 'pending',
                'notes'      => 'Auto turnover task after checkout of #' . $res->res_code . ' (' . $res->guest_name . ')',
                'created_at' => $now,
            ]);
        }

        return $this->get_reservation((int) $res->id);
    }

    public function cancel_reservation($resId)
    {
        $res = $this->get_reservation((int) $resId);
        if (!$res) {
            return false;
        }
        $p = db_prefix();
        $this->db->where('id', (int) $resId)->update($p . 'q4i_htl_reservations', [
            'status'     => 'cancelled',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if ((int) $res->room_id > 0 && $res->status === 'checked_in') {
            $this->db->where('id', (int) $res->room_id)->update($p . 'q4i_htl_rooms', ['occupancy_status' => 'available']);
        }
        return true;
    }

    /* =========================================================================
     * PAYMENTS, CAUTION DEPOSIT & PERFEX INVOICE SYNC
     * ====================================================================== */

    public function record_payment($resId, array $data)
    {
        $res = $this->get_reservation((int) $resId);
        if (!$res) {
            throw new \RuntimeException('Reservation not found.');
        }

        $rawType = (string) ($data['payment_type'] ?? 'folio_payment');
        $pType   = in_array($rawType, ['folio_payment', 'booking_deposit', 'caution_deposit', 'caution_refund'], true) ? $rawType : 'folio_payment';
        $amount  = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Payment amount must be greater than zero.');
        }

        $method  = trim((string) ($data['payment_method'] ?? 'cash')) ?: 'cash';
        $ref     = trim((string) ($data['reference'] ?? ''));
        $p       = db_prefix();
        $staffId = function_exists('get_staff_user_id') ? (int) get_staff_user_id() : 0;

        $perfexPaymentId = (int) ($data['perfex_payment_id'] ?? 0);
        if ($perfexPaymentId === 0 && !empty($data['sync_invoice']) && in_array($pType, ['folio_payment', 'booking_deposit'], true)) {
            $invoice = $this->sync_perfex_invoice((int) $resId);
            if ($invoice && !empty($invoice->id)) {
                $this->load->model('payments_model');
                $pmId = $this->payments_model->add([
                    'invoiceid'                  => (int) $invoice->id,
                    'amount'                     => $amount,
                    'paymentmode'                => $method,
                    'transactionid'              => $ref,
                    'note'                       => 'Hotel Stay #' . $res->res_code,
                    'do_not_redirect'            => true,
                    'do_not_send_email_template' => true,
                ]);
                if ($pmId) {
                    $perfexPaymentId = (int) $pmId;
                }
            }
        }

        $existing = ($perfexPaymentId > 0)
            ? $this->db->where('reservation_id', (int) $resId)->where('perfex_payment_id', $perfexPaymentId)->get($p . 'q4i_htl_payments')->row()
            : null;

        if (!$existing) {
            $this->db->insert($p . 'q4i_htl_payments', [
                'reservation_id'    => (int) $resId,
                'payment_type'      => $pType,
                'payment_method'    => $method,
                'amount'            => $amount,
                'reference'         => $ref,
                'perfex_payment_id' => $perfexPaymentId,
                'recorded_by'       => $staffId,
                'note'              => trim((string) ($data['note'] ?? '')),
                'paid_at'           => date('Y-m-d H:i:s'),
            ]);
        }

        if ($pType === 'caution_deposit') {
            $this->db->where('id', (int) $resId)->update($p . 'q4i_htl_reservations', ['caution_status' => 'held']);
        } elseif ($pType === 'caution_refund') {
            $this->db->where('id', (int) $resId)->update($p . 'q4i_htl_reservations', ['caution_status' => 'refunded']);
        }

        return $this->recalculate_reservation((int) $resId);
    }

    public function settle_caution_deposit($resId, $damageDeduction = 0.0, $refundMethod = 'bank_transfer', $damageNote = '')
    {
        $res = $this->get_reservation((int) $resId);
        if (!$res || (float) $res->caution_deposit <= 0) {
            throw new \RuntimeException('No caution deposit configured on this stay.');
        }

        $deduct = min((float) $res->caution_deposit, max(0.0, round((float) $damageDeduction, 2)));
        $refund = max(0.0, round((float) $res->caution_deposit - $deduct, 2));

        if ($deduct > 0) {
            $this->add_folio_charge((int) $resId, [
                'charge_type' => 'damage_fee',
                'description' => $damageNote ?: 'Caution Deposit Damage / Replacement Deduction',
                'qty'         => 1,
                'unit_price'  => $deduct,
            ]);
            // Apply retained deposit toward that damage folio line
            $this->record_payment((int) $resId, [
                'payment_type'   => 'folio_payment',
                'payment_method' => 'caution_retained',
                'amount'         => $deduct,
                'note'           => 'Retained from guest caution deposit',
            ]);
        }

        if ($refund > 0) {
            $this->record_payment((int) $resId, [
                'payment_type'   => 'caution_refund',
                'payment_method' => $refundMethod,
                'amount'         => $refund,
                'note'           => 'Refunded remaining caution deposit',
            ]);
        } else {
            $this->db->where('id', (int) $resId)->update(db_prefix() . 'q4i_htl_reservations', ['caution_status' => 'forfeited']);
        }

        return $this->get_reservation((int) $resId);
    }

    public function sync_perfex_invoice($resId)
    {
        $res = $this->get_reservation((int) $resId);
        if (!$res) {
            return null;
        }

        $this->load->model('invoices_model');
        if ((int) $res->perfex_invoice_id > 0) {
            $existing = $this->invoices_model->get((int) $res->perfex_invoice_id);
            if ($existing) {
                return $existing;
            }
        }

        $clientId = $this->resolve_hotel_client_id($res);
        if ($clientId <= 0) {
            return null;
        }

        $this->load->model('payment_modes_model');
        $activeModes = array_column($this->payment_modes_model->get(), 'id');
        foreach (['paystack', 'rexpay', 'rave', 'stripe'] as $gw) {
            if (!in_array($gw, $activeModes, true) && get_option('paymentmethod_' . $gw . '_active') == '1') {
                $activeModes[] = $gw;
            }
        }

        $newItems = [];
        $idx = 1;
        foreach ($res->folio_items as $fi) {
            $newItems[] = [
                'order'            => $idx++,
                'description'      => $fi->description,
                'long_description' => strtoupper(str_replace('_', ' ', $fi->charge_type)) . ' (' . $fi->charge_date . ')',
                'qty'              => (float) $fi->qty,
                'unit'             => $fi->charge_type === 'room_night' ? 'Night' : 'Item',
                'rate'             => (float) $fi->unit_price,
                'taxname'          => [],
            ];
        }
        if ((float) $res->vat_amount > 0) {
            $newItems[] = [
                'order'            => $idx++,
                'description'      => 'Hospitality VAT (' . (float) $res->vat_percent . '%)',
                'long_description' => 'Value Added Tax',
                'qty'              => 1,
                'unit'             => '',
                'rate'             => (float) $res->vat_amount,
                'taxname'          => [],
            ];
        }

        $currency   = function_exists('get_base_currency') ? get_base_currency() : null;
        $currencyId = $currency ? (int) $currency->id : 1;
        $nextNumber = (int) (get_option('next_invoice_number') ?: 1);

        $invId = $this->invoices_model->add([
            'clientid'              => $clientId,
            'number'                => $nextNumber,
            'date'                  => date('Y-m-d'),
            'duedate'               => $res->check_out_date,
            'currency'              => $currencyId,
            'subtotal'              => (float) $res->total_bill,
            'discount_percent'      => 0,
            'discount_total'        => 0,
            'discount_type'         => '',
            'total'                 => (float) $res->total_bill,
            'adjustment'            => 0,
            'billing_street'        => 'Reservation #' . $res->res_code . ' (' . $res->guest_name . ')',
            'allowed_payment_modes' => $activeModes,
            'clientnote'            => 'Q4I Hospitality Stay #' . $res->res_code . ' | ' . $res->check_in_date . ' to ' . $res->check_out_date,
            'newitems'              => $newItems,
        ]);

        if ($invId) {
            $this->db->where('id', (int) $res->id)->update(db_prefix() . 'q4i_htl_reservations', [
                'perfex_invoice_id' => (int) $invId,
                'clientid'          => $clientId,
            ]);
            return $this->invoices_model->get((int) $invId);
        }
        return null;
    }

    private function resolve_hotel_client_id($res)
    {
        if ((int) $res->clientid > 0) {
            return (int) $res->clientid;
        }
        $configured = (int) get_option('q4i_htl_walkin_client_id');
        $clientsTbl = db_prefix() . 'clients';
        if ($configured > 0 && $this->db->where('userid', $configured)->count_all_results($clientsTbl) > 0) {
            return $configured;
        }
        $existing = $this->db->where('company', 'Hotel & Short-Let Guest')->get($clientsTbl)->row();
        if ($existing) {
            update_option('q4i_htl_walkin_client_id', (string) $existing->userid);
            return (int) $existing->userid;
        }
        $this->db->insert($clientsTbl, [
            'company'     => 'Hotel & Short-Let Guest',
            'phonenumber' => '',
            'datecreated' => date('Y-m-d H:i:s'),
            'active'      => 1,
        ]);
        $newId = (int) $this->db->insert_id();
        if ($newId > 0) {
            update_option('q4i_htl_walkin_client_id', (string) $newId);
        }
        return $newId;
    }

    public function handle_perfex_invoice_paid($invoiceId, $payment)
    {
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'q4i_htl_reservations')) {
            return;
        }
        $res = $this->db->where('perfex_invoice_id', (int) $invoiceId)->get($p . 'q4i_htl_reservations')->row();
        if (!$res) {
            return;
        }

        $pmId = (int) ($payment->paymentid ?? $payment->id ?? 0);
        $this->record_payment((int) $res->id, [
            'payment_type'      => 'booking_deposit',
            'payment_method'    => (string) ($payment->paymentmode ?: 'online_invoice'),
            'amount'            => (float) $payment->amount,
            'reference'         => (string) ($payment->transactionid ?? ''),
            'perfex_payment_id' => $pmId,
            'note'              => 'Online Checkout via Perfex Invoice #' . $invoiceId,
        ]);

        if ($res->status === 'pending_payment') {
            $this->db->where('id', (int) $res->id)->update($p . 'q4i_htl_reservations', ['status' => 'confirmed']);
        }
    }

    /* =========================================================================
     * TWO-WAY BRIDGE FROM #1 RESTAURANT & #2 LOUNGE INTO GUEST ROOM FOLIO
     * ====================================================================== */

    public function get_open_restaurant_orders_for_folio()
    {
        if (!q4i_hotel_restaurant_available()) {
            return [];
        }
        $p = db_prefix();
        return $this->db
            ->select('id, order_number, order_type, customer_name, total, paid_amount, status')
            ->where_not_in('status', ['closed', 'cancelled'])
            ->where('payment_status !=', 'paid')
            ->order_by('id', 'DESC')
            ->limit(50)
            ->get($p . 'q4i_rest_orders')
            ->result();
    }

    public function get_open_lounge_tabs_for_folio()
    {
        if (!q4i_hotel_lounge_available()) {
            return [];
        }
        $p = db_prefix();
        return $this->db
            ->where('status', 'open')
            ->order_by('id', 'DESC')
            ->limit(50)
            ->get($p . 'q4i_lng_tabs')
            ->result();
    }

    /**
     * Transfer an unpaid Q4I Restaurant Room-Service / Dining Order onto a checked-in Hotel Room Folio.
     *
     * @param int $resId
     * @param int $restOrderId
     * @return object Updated reservation
     */
    public function charge_restaurant_order_to_room($resId, $restOrderId)
    {
        if (!q4i_hotel_restaurant_available()) {
            throw new \RuntimeException('Q4I Restaurant module is not installed.');
        }

        $res = $this->get_reservation((int) $resId);
        if (!$res || $res->status !== 'checked_in') {
            throw new \RuntimeException('Charges can only be transferred to a Checked-In guest room.');
        }

        $this->load->model('q4i_restaurant/q4i_restaurant_model');
        $order = $this->q4i_restaurant_model->get_order((int) $restOrderId);
        if (!$order) {
            throw new \RuntimeException('Restaurant order not found.');
        }

        $due = round((float) $order->balance_due, 2);
        if ($due <= 0) {
            throw new \RuntimeException('Restaurant order #' . $order->order_number . ' has already been settled.');
        }

        $updatedRes = $this->add_folio_charge((int) $res->id, [
            'charge_type' => 'restaurant_pos',
            'source_ref'  => 'REST-' . (int) $order->id,
            'description' => 'Room Service / Restaurant Order #' . $order->order_number . ($order->customer_name ? ' (' . $order->customer_name . ')' : ''),
            'qty'         => 1,
            'unit_price'  => $due,
        ]);

        // Settle the Restaurant Order without emitting a duplicate Perfex Invoice
        $this->q4i_restaurant_model->record_payment((int) $order->id, [
            'amount'              => $due,
            'payment_method'      => 'room_folio',
            'split_label'         => 'Charged to Room ' . ($res->room_number ?: $res->res_code),
            'reference'           => $res->res_code,
            'close_on_paid'       => 1,
            'skip_perfex_invoice' => true,
        ]);

        return $updatedRes;
    }

    /**
     * Transfer an open Q4I Lounge VIP Tab onto a checked-in Hotel Room Folio.
     *
     * @param int $resId
     * @param int $tabId
     * @return object Updated reservation
     */
    public function charge_lounge_tab_to_room($resId, $tabId)
    {
        if (!q4i_hotel_lounge_available()) {
            throw new \RuntimeException('Q4I Lounge module is not installed.');
        }

        $res = $this->get_reservation((int) $resId);
        if (!$res || $res->status !== 'checked_in') {
            throw new \RuntimeException('Lounge tabs can only be transferred to a Checked-In guest room.');
        }

        $this->load->model('q4i_lounge/q4i_lounge_model');
        $tab = $this->q4i_lounge_model->get_tab((int) $tabId);
        if (!$tab || $tab->status !== 'open') {
            throw new \RuntimeException('Open lounge tab not found.');
        }

        $due = max(0.0, round((float) $tab->current_spend - (float) $tab->deposit_paid, 2));
        if ($due <= 0) {
            $due = round((float) $tab->current_spend, 2);
        }
        if ($due <= 0) {
            throw new \RuntimeException('Lounge tab #' . $tab->tab_code . ' has zero chargeable balance.');
        }

        $updatedRes = $this->add_folio_charge((int) $res->id, [
            'charge_type' => 'lounge_tab',
            'source_ref'  => 'LNG-' . (int) $tab->id,
            'description' => 'VIP Lounge Tab #' . $tab->tab_code . ($tab->booth_label ? ' (' . $tab->booth_label . ')' : ''),
            'qty'         => 1,
            'unit_price'  => $due,
        ]);

        $this->q4i_lounge_model->close_tab((int) $tab->id);
        return $updatedRes;
    }

    /* =========================================================================
     * HOUSEKEEPING BOARD & QUERIES
     * ====================================================================== */

    public function update_room_housekeeping($roomId, $status, $staffName = '', $notes = '')
    {
        $rawHk = (string) $status;
        if (!in_array($rawHk, ['clean', 'dirty', 'inspecting', 'out_of_order'], true)) {
            return false;
        }
        $p = db_prefix();
        $this->db->where('id', (int) $roomId)->update($p . 'q4i_htl_rooms', ['housekeeping_status' => $rawHk]);

        if ($rawHk === 'clean') {
            $this->db->where('room_id', (int) $roomId)->where('status !=', 'completed')->update($p . 'q4i_htl_housekeeping_logs', [
                'status'              => 'completed',
                'assigned_staff_name' => trim((string) $staffName) ?: null,
                'notes'               => trim((string) $notes) ?: 'Room verified clean',
                'completed_at'        => date('Y-m-d H:i:s'),
            ]);
        }
        return true;
    }

    public function get_housekeeping_tasks()
    {
        $p = db_prefix();
        return $this->db
            ->select('hk.*, r.room_number, r.floor_label, r.housekeeping_status, r.occupancy_status')
            ->from($p . 'q4i_htl_housekeeping_logs AS hk')
            ->join($p . 'q4i_htl_rooms AS r', 'r.id = hk.room_id', 'left')
            ->order_by('hk.id', 'DESC')
            ->limit(80)
            ->get()
            ->result();
    }

    public function get_reservation($id)
    {
        return $this->fetch_reservation_by('r.id', (int) $id);
    }

    public function get_reservation_by_token($token)
    {
        return $this->fetch_reservation_by('r.res_token', trim((string) $token));
    }

    private function fetch_reservation_by($col, $val)
    {
        $p = db_prefix();
        $res = $this->db
            ->select('r.*, rt.name AS room_type_name, rm.room_number, rm.floor_label, rm.wifi_ssid, rm.wifi_password, rm.door_code')
            ->from($p . 'q4i_htl_reservations AS r')
            ->join($p . 'q4i_htl_room_types AS rt', 'rt.id = r.room_type_id', 'left')
            ->join($p . 'q4i_htl_rooms AS rm', 'rm.id = r.room_id', 'left')
            ->where($col, $val)
            ->get()
            ->row();

        if (!$res) {
            return null;
        }

        $res->folio_items = $this->db->where('reservation_id', (int) $res->id)->order_by('id', 'ASC')->get($p . 'q4i_htl_folio_items')->result();
        $res->payments    = $this->db->where('reservation_id', (int) $res->id)->order_by('id', 'ASC')->get($p . 'q4i_htl_payments')->result();
        $res->balance_due = max(0.0, round((float) $res->total_bill - (float) $res->paid_amount, 2));

        if ((int) $res->perfex_invoice_id > 0) {
            $inv = $this->db->select('hash')->where('id', (int) $res->perfex_invoice_id)->get($p . 'invoices')->row();
            $res->invoice_hash = $inv ? $inv->hash : '';
        } else {
            $res->invoice_hash = '';
        }

        return $res;
    }

    public function get_reservations($status = '')
    {
        $p = db_prefix();
        $this->db->select('r.*, rt.name AS room_type_name, rm.room_number');
        $this->db->from($p . 'q4i_htl_reservations AS r');
        $this->db->join($p . 'q4i_htl_room_types AS rt', 'rt.id = r.room_type_id', 'left');
        $this->db->join($p . 'q4i_htl_rooms AS rm', 'rm.id = r.room_id', 'left');
        if ($status !== '') {
            $this->db->where('r.status', $status);
        }
        $this->db->order_by('r.id', 'DESC')->limit(120);
        return $this->db->get()->result();
    }
}

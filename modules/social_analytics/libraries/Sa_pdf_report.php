<?php defined('BASEPATH') or exit('No direct script access allowed');

if (!class_exists('App_pdf', false)) {
    class App_pdf
    {
        protected $tag = '';
        public function __construct() {}
        public function set_view_vars($vars) {}
        public function build() {}
        public function stream() {}
    }
}

class Sa_pdf_report extends App_pdf
{
    protected $report_data;

    public function __construct($report_data)
    {
        $this->report_data = $report_data;
        parent::__construct();
    }

    public function prepare()
    {
        $this->set_view_vars([
            'report' => $this->report_data,
        ]);

        return $this->build();
    }

    protected function type()
    {
        return 'social-analytics-executive-report';
    }

    protected function file_path()
    {
        return module_views_path('social_analytics', 'reports/pdf_template.php');
    }

    /**
     * Generate HTML output for printable white-label executive report
     *
     * @return string
     */
    public function get_html()
    {
        $CI = &get_instance();
        return $CI->load->view('social_analytics/reports/executive_template', ['report' => $this->report_data], true);
    }
}


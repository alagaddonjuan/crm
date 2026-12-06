<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $registerTo = $register_url ?? perfex_saas_q4i_landing_register_url(); ?>
<section class="report-customize section section-padding-top-bottom">
  <div class="container">
    <div class="report-customize__wrapper">
      <div class="row g-4">
        <div class="col-lg-5">
          <div class="report-customize__item type-1">
            <div class="item-content">
              <h3 class="item-title text-anime">
                Easily Customize
                <br class="d-none d-lg-block" />
                Every Business Report
              </h3>
              <p>
                Track MRR, daily POS collections, unpaid invoices, staff tasks, and department KPIs across every branch in real time without manual Excel reconciliations.
              </p>
            </div>
            <a class="saaslyn-1-btn v2" href="<?= html_escape($registerTo); ?>">Start Free Trial</a>
          </div>
        </div>
        <div class="col-lg-7">
          <div class="report-customize__item type-2">
            <canvas id="homeOneReportChart"></canvas>
          </div>
        </div>
        <div class="col-lg-7">
          <div class="report-customize__item type-3">
            <div class="activity">
              <div class="activity-header">
                <h4 class="title">Live Team Velocity</h4>
                <div class="avatars">
                  <img src="<?= perfex_saas_q4i_landing_asset('images/report-customize/user-avatar-1.png'); ?>" alt="team member" />
                  <img src="<?= perfex_saas_q4i_landing_asset('images/report-customize/user-avatar-2.png'); ?>" alt="team member" />
                  <img src="<?= perfex_saas_q4i_landing_asset('images/report-customize/user-avatar-3.png'); ?>" alt="team member" />
                </div>
              </div>
              <div class="progress-wrapper">
                <div class="progress"></div>
                <div class="progress"></div>
                <div class="progress"></div>
                <div class="progress"></div>
                <div class="progress"></div>
                <div class="progress"></div>
                <div class="progress"></div>
                <span class="progress-percentage">145%</span>
              </div>
            </div>
            <div class="profile">
              <div class="avatar">
                <img src="<?= perfex_saas_q4i_landing_asset('images/report-customize/user-avatar-4.png'); ?>" alt="operations lead" />
              </div>
              <h3 class="title">Operations Hub</h3>
              <h4 class="designation">Automated SaaS Provisioning</h4>
            </div>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="report-customize__item type-1">
            <div class="item-content">
              <h3 class="item-title text-anime">
                Speed Up
                <br class="d-none d-lg-block" />
                Decision Making
              </h3>
              <p>
                Spot overdue accounts, high-performing staff, and top revenue channels in seconds.
              </p>
              <div class="analysis-list">
                <ul>
                  <li>
                    <?= perfex_saas_q4i_landing_check_svg('white'); ?>
                    Automated invoice &amp; subscription renewal alerts
                  </li>
                  <li>
                    <?= perfex_saas_q4i_landing_check_svg('white'); ?>
                    Multi-currency NGN, USD &amp; gateway reconciliation
                  </li>
                  <li>
                    <?= perfex_saas_q4i_landing_check_svg('white'); ?>
                    Role-based permissions for staff &amp; client portals
                  </li>
                </ul>
              </div>
            </div>
            <a class="saaslyn-1-btn v2" href="<?= site_url('features'); ?>">Explore Features</a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <img src="<?= perfex_saas_q4i_landing_asset('images/report-customize/bg-shape.png'); ?>" alt="reports background" class="bg-shape" />
</section>

<section class="reports section section-padding-top-bottom">
  <img src="<?= perfex_saas_q4i_landing_asset('images/reports/shape-1.png'); ?>" alt="reports accent left" class="shape-1" />
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-9 col-lg-8 col-xxl-7">
        <div class="section-header">
          <h2 class="section-title text-anime">
            Built-In Analytics From Day One
          </h2>
        </div>
      </div>
    </div>
    <div class="row row-padding-top">
      <div class="col-12">
        <div class="reports__item-wrapper">
          <div class="reports__item">
            <div class="item-thumb">
              <canvas id="crmBarChart"></canvas>
            </div>
            <div class="item-content">
              <h3 class="title text-anime">Unify Leads, Payments &amp; Operations</h3>
              <p>
                Connect marketing forms, invoices, Paystack/Flutterwave receipts, and support tickets in one timeline.
              </p>
            </div>
          </div>
          <div class="reports__item">
            <div class="item-content">
              <h3 class="title text-anime">Scale Workflows Across Teams</h3>
              <p>
                Standardize approvals, kitchen/clinic/salon queues, and recurring retainers as your business adds branches.
              </p>
            </div>
            <div class="item-thumb">
              <canvas id="workflowBarChart"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <img src="<?= perfex_saas_q4i_landing_asset('images/reports/shape-2.png'); ?>" alt="reports accent right" class="shape-2" />
</section>

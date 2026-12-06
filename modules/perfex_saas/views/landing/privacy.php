<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $brand = $brand ?? perfex_saas_q4i_landing_brand(); ?>
<section class="privacy-policy section section-padding-top-bottom">
  <div class="container">
    <div class="row justify-content-between gy-5">
      <div class="col-lg-8 col-md-12 order-2 order-lg-1">
        <div id="condition-1" class="condition-content">
          <span class="q4i-legal-meta">Last Updated: December 2026</span>
          <h3 class="terms-title">1. Your Privacy at <?= html_escape($brand['legal_name']); ?></h3>
          <p class="terms-desc">
            <?= html_escape($brand['legal_name']); ?> (&ldquo;Q4I&rdquo;, &ldquo;we&rdquo;, &ldquo;us&rdquo;) is committed to safeguarding personal and business data collected through <?= html_escape($brand['brand_name']); ?> in accordance with the Nigeria Data Protection Act (NDPA) and international privacy standards.
          </p>
          <p class="terms-inner-desc terms-desc">
            This Privacy Policy explains what information we collect when you visit our website, create a client account, or administer a cloud workspace, how that data is protected, and how you exercise your privacy rights.
          </p>
        </div>

        <div id="condition-2" class="condition-content">
          <h3 class="terms-title">2. Information We Collect</h3>
          <p class="terms-desc">
            When you register or interact with <?= html_escape($brand['brand_name']); ?>, we may collect account and organization details including your full name, business name, preferred industry vertical, email address, telephone number, billing address, chosen subdomain/domain, support requests, and technical diagnostics (IP address, browser type, session cookies).
          </p>
          <p class="terms-inner-desc terms-desc">
            Our platform is designed for organizations and business users over 18 years of age. For specialized workflows that involve minor records entered by authorized institutions (such as clinic patient profiles or Safe-Kids church check-ins), the Customer acting as Data Controller is responsible for obtaining appropriate parental or guardian consent.
          </p>
        </div>

        <div id="condition-3" class="condition-content">
          <h3 class="terms-title">3. How We Use Information</h3>
          <p class="terms-desc">
            We process account data solely to: provision and maintain your isolated CRM workspace; authenticate logins and prevent fraud; calculate usage limits, coupons, and affiliate attribution; process invoices and payment confirmations; deliver support responses; and notify you of essential security or product updates.
          </p>
          <p class="terms-inner-desc terms-desc">
            Optional marketing or onboarding announcements are sent only with permission and include one-click unsubscribe options.
          </p>
        </div>

        <div id="condition-4" class="condition-content">
          <h3 class="terms-title">4. Tenant Isolation, Storage &amp; Payment Security</h3>
          <p class="terms-desc">
            Each tenant workspace is logically isolated in dedicated database schemas/prefixes and scoped media directories. Sensitive integration credentials (including client vault secrets) use industry-standard encryption at rest and HTTPS/TLS encryption in transit.
          </p>
          <p class="terms-inner-desc terms-desc">
            <strong>Payment Card Non-Storage:</strong> Card details and bank PINs are never stored directly on <?= html_escape($brand['brand_name']); ?> servers. Payments are tokenized and handled directly by PCI-DSS compliant gateways (Paystack, Flutterwave, RexPay, or Stripe).
          </p>
          <p class="terms-inner-desc terms-desc">
            In the unlikely event of a verified personal-data security incident affecting your account, Q4I will promptly investigate and notify affected account administrators in compliance with NDPA breach-notification timelines.
          </p>
        </div>

        <div id="condition-5" class="condition-content">
          <h3 class="terms-title">5. Cookies &amp; Session Tokens</h3>
          <p class="terms-desc">
            <?= html_escape($brand['brand_name']); ?> uses strictly necessary cookies and session identifiers for CSRF form protection, authenticated portal sessions, chosen plan preservation during signup, and referral/coupon attribution. Disabling essential cookies in your browser may prevent login or checkout flows from working correctly.
          </p>
        </div>

        <div id="condition-6" class="condition-content">
          <h3 class="terms-title">6. Sub-Processors &amp; Lawful Disclosure</h3>
          <p class="terms-desc">
            We share limited data strictly with trusted infrastructure sub-processors required to operate the platform (cloud hosting, transactional SMTP delivery, and payment gateways Customer selects) under confidentiality obligations. We never sell or rent customer lists to third parties.
          </p>
          <p class="terms-inner-desc terms-desc">
            We may disclose account records if legally compelled by a valid Nigerian or competent statutory authority, court order, or law enforcement request, or when necessary to protect platform integrity and legal rights.
          </p>
        </div>

        <div id="condition-7" class="condition-content">
          <h3 class="terms-title">7. Data Retention &amp; Your NDPA Rights</h3>
          <p class="terms-desc">
            We retain account and billing records for as long as your workspace remains active or as required by financial, audit, and statutory tax retention laws. Upon verified workspace termination or deletion requests, tenant databases are purged according to scheduled backup retention cycles.
          </p>
          <p class="terms-inner-desc terms-desc">
            Under applicable data protection law, you may request access to, correction of, export of, or deletion of your Personal Data through your Client Portal profile or by contacting our privacy team.
          </p>
        </div>

        <div id="condition-8" class="condition-content">
          <h3 class="terms-title">8. Policy Updates</h3>
          <p class="terms-desc">
            We may revise this Privacy Policy periodically as regulations or platform features evolve. The updated version becomes effective once published on this page with an updated revision date.
          </p>
        </div>

        <div id="condition-9" class="condition-content">
          <h3 class="terms-title">9. Privacy Contact</h3>
          <p class="terms-desc">
            Questions, data access requests, or NDPA inquiries may be directed to <?= html_escape($brand['legal_name']); ?> via email at
            <a href="mailto:<?= html_escape($brand['email']); ?>" style="color: #7397e9;"><?= html_escape($brand['email']); ?></a>
            or by calling <?= html_escape($brand['phone']); ?>.
          </p>
        </div>
      </div>

      <div class="col-lg-4 order-1 order-lg-2">
        <div class="table-content text-start">
          <h3 class="terms-title">Table of Contents</h3>
          <ul class="custom-ul">
            <li><a href="#condition-1">1. Your Privacy at Q4I</a></li>
            <li><a href="#condition-2">2. Information We Collect</a></li>
            <li><a href="#condition-3">3. How We Use Information</a></li>
            <li><a href="#condition-4">4. Isolation &amp; Payment Security</a></li>
            <li><a href="#condition-5">5. Cookies &amp; Session Tokens</a></li>
            <li><a href="#condition-6">6. Sub-Processors &amp; Disclosure</a></li>
            <li><a href="#condition-7">7. Retention &amp; NDPA Rights</a></li>
            <li><a href="#condition-8">8. Policy Updates</a></li>
            <li><a href="#condition-9">9. Privacy Contact</a></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

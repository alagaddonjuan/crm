<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $brand = $brand ?? perfex_saas_q4i_landing_brand(); ?>
<section class="privacy-policy section section-padding-top-bottom">
  <div class="container">
    <div class="row justify-content-between gy-5">
      <div class="col-lg-8 col-md-12 order-2 order-lg-1">
        <div class="condition-content">
          <span class="q4i-legal-meta">Effective Date: December 2026</span>
          <h3 class="terms-title"><?= html_escape($brand['brand_name']); ?> &mdash; Terms of Service</h3>
          <p class="terms-desc">
            These Terms of Service (&ldquo;Terms&rdquo;) govern public commercial access to and use of the <strong><?= html_escape($brand['brand_name']); ?></strong> multi-tenant cloud software-as-a-service platform (<a href="<?= site_url('/'); ?>" style="color: #7397e9;"><?= html_escape(rtrim(site_url('/'), '/')); ?></a>) provided to external businesses, organizations, and creators worldwide by <?= html_escape($brand['legal_name']); ?> (&ldquo;Q4I&rdquo;, &ldquo;we&rdquo;, &ldquo;our&rdquo;, or &ldquo;us&rdquo;). By creating an account or administering a workspace, you agree to these Terms on behalf of yourself and your organization (&ldquo;Customer&rdquo; or &ldquo;you&rdquo;).
          </p>
        </div>

        <div id="condition-1" class="condition-content">
          <h3 class="terms-title">1. Platform Access &amp; Workspace Provisioning</h3>
          <p class="terms-desc">
            Subject to compliance with these Terms and active subscription payment, Q4I grants Customer a non-exclusive, non-transferable right to access its isolated <?= html_escape($brand['brand_name']); ?> tenant instance(s) and enabled industry modules during the subscription term.
          </p>
          <p class="terms-inner-desc terms-desc">
            You must be at least 18 years old and authorized to bind your organization. You are responsible for safeguarding administrator credentials, assigning staff role permissions appropriately, and all activity occurring within your tenant workspace.
          </p>
        </div>

        <div id="condition-2" class="condition-content">
          <h3 class="terms-title">2. Subscriptions, Trials &amp; Payments</h3>
          <p class="terms-desc">
            Eligible plans may include a 14-day free trial prior to paid billing. Paid subscriptions renew automatically according to the selected plan cycle unless canceled from your client billing portal prior to renewal.
          </p>
          <p class="terms-inner-desc terms-desc">
            All subscription fees are processed securely through supported payment processors including Paystack, Flutterwave, RexPay, and Stripe, or approved bank transfer. Applicable statutory taxes (including VAT or withholding taxes where relevant) remain the responsibility of the Customer unless stated otherwise on an official invoice.
          </p>
        </div>

        <div id="condition-3" class="condition-content">
          <h3 class="terms-title">3. Customer Data Ownership &amp; Isolation</h3>
          <p class="terms-desc">
            Customer retains full ownership and intellectual property rights over all business records, client lists, invoices, medical/ministry/agency entries, and uploaded documents stored inside Customer&rsquo;s dedicated tenant database and file directory.
          </p>
          <p class="terms-inner-desc terms-desc">
            Q4I does not sell, rent, or monetize Customer tenant records. We access workspace configuration solely as necessary to provision modules, provide requested technical support, maintain infrastructure security, or comply with lawful court orders.
          </p>
        </div>

        <div id="condition-4" class="condition-content">
          <h3 class="terms-title">4. Acceptable Use</h3>
          <p class="terms-desc">
            You agree not to use <?= html_escape($brand['brand_name']); ?> for unlawful activities, spam messaging, phishing, distribution of malicious code, unauthorized vulnerability scanning across tenant boundaries, or reselling access outside permitted Agency multi-workspace limits.
          </p>
          <p class="terms-inner-desc terms-desc">
            Q4I reserves the right to temporarily suspend workspaces that violate acceptable use or endanger platform stability, with notice to the primary account holder whenever legally permitted.
          </p>
        </div>

        <div id="condition-5" class="condition-content">
          <h3 class="terms-title">5. Third-Party Gateways, TikTok &amp; Social API Integrations</h3>
          <p class="terms-desc">
            <?= html_escape($brand['brand_name']); ?> enables external customer workspaces to connect their own accounts with external providers including Paystack, Flutterwave, RexPay, Stripe, TikTok (Login Kit &amp; Content Posting API), Facebook, Instagram, Threads, X, YouTube, LinkedIn, WhatsApp APIs, and SMTP relays. Users who authorize a TikTok account via <?= html_escape($brand['brand_name']); ?> retain sole responsibility for all published videos, captions, and media and agree to comply with TikTok&rsquo;s Terms of Service and Community Guidelines.
          </p>
          <p class="terms-inner-desc terms-desc">
            Q4I provides technical software integration tools to subscribing Customers only and is not responsible for uptime, API quota limits, moderation decisions, or settlement policies enforced by independent third-party providers.
          </p>
        </div>

        <div id="condition-6" class="condition-content">
          <h3 class="terms-title">6. Service Availability, Cancellation &amp; Refunds</h3>
          <p class="terms-desc">
            Cloud workspaces are provisioned digitally and become active immediately upon registration or payment confirmation. If you cancel a paid subscription, access continues through the end of the current paid billing cycle.
          </p>
          <p class="terms-inner-desc terms-desc">
            Except where required by applicable consumer protection law, fees already settled for activated billing periods are non-refundable, though verified duplicate charges or billing errors are credited or refunded promptly upon support review.
          </p>
        </div>

        <div id="condition-7" class="condition-content">
          <h3 class="terms-title">7. Warranties &amp; Limitation of Liability</h3>
          <p class="terms-desc">
            The Services are provided on an &ldquo;as is&rdquo; and &ldquo;as available&rdquo; basis. While Q4I maintains commercially reasonable uptime safeguards, automated backups, and security patching, we do not warrant uninterrupted error-free operation across external networks or third-party integrations.
          </p>
          <p class="terms-inner-desc terms-desc">
            To the fullest extent permitted by law, <?= html_escape($brand['legal_name']); ?> shall not be liable for indirect, incidental, special, consequential, or lost-profit damages. Our aggregate cumulative liability arising out of or relating to the Services shall not exceed the total subscription fees paid by Customer during the three (3) months preceding the claim.
          </p>
        </div>

        <div id="condition-8" class="condition-content">
          <h3 class="terms-title">8. Amendments &amp; Governing Law</h3>
          <p class="terms-desc">
            We may update these Terms periodically to reflect new platform capabilities or regulatory obligations. Material updates will be posted on this page with an updated effective date, and continued use after notice constitutes acceptance.
          </p>
          <p class="terms-inner-desc terms-desc">
            These Terms are governed by the laws of the Federal Republic of Nigeria, without regard to conflict-of-law principles.
          </p>
        </div>

        <div id="condition-9" class="condition-content">
          <h3 class="terms-title">9. Contact Us</h3>
          <p class="terms-desc">
            For legal, billing, or service questions regarding these Terms, contact <?= html_escape($brand['legal_name']); ?> at
            <a href="mailto:<?= html_escape($brand['email']); ?>" style="color: #7397e9;"><?= html_escape($brand['email']); ?></a>
            or <?= html_escape($brand['address']); ?>.
          </p>
        </div>
      </div>

      <div class="col-lg-4 order-1 order-lg-2">
        <div class="table-content text-start">
          <h3 class="terms-title">Table of Contents</h3>
          <ul class="custom-ul">
            <li><a href="#condition-1">1. Platform Access &amp; Provisioning</a></li>
            <li><a href="#condition-2">2. Subscriptions, Trials &amp; Payments</a></li>
            <li><a href="#condition-3">3. Data Ownership &amp; Isolation</a></li>
            <li><a href="#condition-4">4. Acceptable Use</a></li>
            <li><a href="#condition-5">5. Gateways, TikTok &amp; Social APIs</a></li>
            <li><a href="#condition-6">6. Cancellation &amp; Refunds</a></li>
            <li><a href="#condition-7">7. Limitation of Liability</a></li>
            <li><a href="#condition-8">8. Amendments &amp; Governing Law</a></li>
            <li><a href="#condition-9">9. Contact Us</a></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
require_once __DIR__ . '/config/config.php';

$page_title = 'Privacy Policy';
include 'includes/header.php';
?>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    :root {
        --primary-color: #10b981;
        --secondary-color: #6366f1;
        --bg-warm: #fefdfb;
        --text-dark: #1e293b;
        --text-muted: #64748b;
    }

    body {
        background-color: var(--bg-warm);
        font-family: 'Poppins', sans-serif;
    }

    .policy-hero {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        padding: 5rem 0;
        color: white;
        margin-bottom: 4rem;
        position: relative;
        overflow: hidden;
    }

    .policy-hero::after {
        content: '';
        position: absolute;
        bottom: -50px;
        right: 10%;
        width: 200px;
        height: 200px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
    }

    .policy-content {
        background: white;
        border-radius: 20px;
        padding: 3rem;
        box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.05);
        border: 1px solid #f1f5f9;
        margin-bottom: 3rem;
    }

    .last-updated {
        background: #ecfdf5;
        padding: 1rem 1.5rem;
        border-radius: 12px;
        border-left: 5px solid var(--primary-color);
        margin-bottom: 2.5rem;
        color: #064e3b;
        font-weight: 500;
        display: inline-block;
    }

    .policy-content h2 {
        color: var(--text-dark);
        font-weight: 700;
        margin-top: 2.5rem;
        margin-bottom: 1.25rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid #e2e8f0;
    }

    .policy-content h3 {
        color: var(--primary-color);
        font-weight: 600;
        margin-top: 1.75rem;
        margin-bottom: 1rem;
        font-size: 1.2rem;
    }

    .policy-content p {
        color: var(--text-muted);
        line-height: 1.8;
        margin-bottom: 1rem;
    }

    .policy-content ul, .policy-content ol {
        margin-bottom: 1.5rem;
        padding-left: 1.5rem;
    }

    .policy-content li {
        color: var(--text-muted);
        margin-bottom: 0.5rem;
        line-height: 1.7;
    }

    .contact-box {
        background: #f8fafc;
        padding: 2rem;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        text-align: center;
        margin-top: 3rem;
    }
</style>

<div class="policy-hero text-center">
    <div class="container position-relative z-1">
        <h1 class="display-4 fw-bold mb-3">Privacy Policy</h1>
        <p class="lead mb-0 opacity-90 mx-auto" style="max-width: 600px;">We are committed to protecting your personal data.</p>
    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="policy-content">
                <div class="last-updated">
                    <i class="far fa-calendar-alt me-2"></i> Last Updated: December 20, 2026
                </div>

                <p class="lead mb-4">
                    At <?php echo SITE_NAME; ?>, we value your trust and are committed to protecting your privacy. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our website at mystudy.com.ng and our mobile application, MyStudy Base (the &ldquo;App&rdquo;) on Android and any other platform where we publish it. It applies to the website, the App, and the services offered through both.
                </p>
                <p>
                    By using the website or the App, you agree to this policy. If you do not agree, please do not use them.
                </p>

                <h2>1. Information We Collect</h2>

                <h3>1.1 Information you give us</h3>
                <p>When you register for an account, we collect:</p>
                <ul>
                    <li>Full name</li>
                    <li>Email address</li>
                    <li>Password (stored in a protected form, never in plain text)</li>
                    <li>Educational information (level, school, university, department, or course)</li>
                    <li>Profile picture (optional)</li>
                    <li>Any information you send to us through support tickets or the contact page</li>
                </ul>

                <h3>1.2 Content you create</h3>
                <p>When you use the community, chats, battles, quizzes, or upload materials, we store what you send: questions and answers, comments, messages, quiz results, points, certificates, uploaded files, and photos or receipts you attach.</p>

                <h3>1.3 Payment information</h3>
                <p>Some features need a payment (for example entry fees, materials, or rewards). Payments are handled by our payment provider, Paystack. We receive the payment reference, amount, status, and the details you give at checkout, such as your name, email, and bank account details needed to pay a reward. We do not store your full card number. Paystack handles card data under its own privacy policy.</p>

                <h3>1.4 Usage and device data</h3>
                <p>We automatically collect certain information when you use the website or the App. This does not directly reveal your identity, but it may include:</p>
                <ul>
                    <li>IP address</li>
                    <li>Browser, device type, and device model</li>
                    <li>Operating system and app version</li>
                    <li>Language preferences</li>
                    <li>Referring URLs</li>
                    <li>Country and general location</li>
                    <li>How and when you use the website and the App</li>
                </ul>

                <h3>1.5 Push notifications</h3>
                <p>If you allow notifications, the App registers your device with Firebase Cloud Messaging (Google) and stores a push token linked to your account. We use it to send alerts about messages, results, challenges, and support replies. You can turn notifications off at any time in your device settings or in the App settings. We then stop sending push notifications to that device.</p>

                <h3>1.6 Data stored on your device</h3>
                <p>The App keeps some data on your device so it works fast and can work offline:</p>
                <ul>
                    <li>Your login token, kept in the device&rsquo;s protected storage</li>
                    <li>Saved papers and downloaded files you choose to save for offline use</li>
                    <li>A queue of actions made offline, sent to our servers when you are back online</li>
                </ul>
                <p>This data stays on the device. Logging out removes the token. Uninstalling the App removes the local data. Text you only saved offline is not sent to us until the App can connect.</p>

                <h3>1.7 Permissions the App asks for</h3>
                <ul>
                    <li>Photos and media: to pick a picture for your profile, a post, a comment, or a receipt</li>
                    <li>Camera: to take a picture of a receipt or material</li>
                    <li>Files: to choose or save a document</li>
                    <li>Notifications: to send alerts</li>
                    <li>Internet and network state: to reach our servers</li>
                </ul>
                <p>The App does not ask for your location, contacts, microphone, or SMS. You can refuse any permission. If you do, the feature that needs it will not work.</p>

                <h2>2. How We Use Your Information</h2>
                <p>We use the information we collect or receive:</p>
                <ul>
                    <li><strong>To create and run your account:</strong> sign in, keep your session, and keep your device logged in.</li>
                    <li><strong>To provide the service:</strong> serve quizzes, materials, videos, novels, challenges, battles, community posts, chats, points, leaderboards, rewards, and certificates.</li>
                    <li><strong>To send notices:</strong> results, challenge updates, messages, and support replies, in the App or by push notification.</li>
                    <li><strong>To take and confirm payments:</strong> entry fees, materials, rewards, and refunds.</li>
                    <li><strong>To protect our services:</strong> prevent fraud, abuse, cheating, and spam, and keep the platform safe.</li>
                    <li><strong>To show ads:</strong> keep the free parts of the App and website free (see section 3).</li>
                    <li><strong>To improve the platform:</strong> understand how features are used and fix problems.</li>
                    <li><strong>To follow the law:</strong> keep records where the law requires us to.</li>
                </ul>

                <h2>3. Advertising and Third-Party Services</h2>

                <h3>3.1 Ads in the App</h3>
                <p>The App shows ads through Google Mobile Ads (AdMob). AdMob may collect and use your advertising ID, device information, IP address, and app usage to show ads and measure them. Some ads are rewarded ads: you choose to watch one to unlock a benefit. Google uses this data under the <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">Google Privacy Policy</a>. You can reset or delete your advertising ID, or turn off personalised ads, in your Android device settings under Google &rsaquo; Ads. You can also buy or use the ad-free options where we offer them.</p>

                <h3>3.2 Other service providers</h3>
                <p>We share information with providers that help us run the service:</p>
                <ul>
                    <li>Hosting and database providers, who store our website and data</li>
                    <li>Google Firebase Cloud Messaging, for push notifications</li>
                    <li>Google AdMob, for ads</li>
                    <li>Paystack, for payments</li>
                    <li>Our email provider, for account and support emails</li>
                </ul>
                <p>These providers use the data only to perform their service for us.</p>

                <h2>4. Disclosure of Your Information</h2>

                <h3>4.1 By law or to protect rights</h3>
                <p>If we believe that sharing information about you is necessary to respond to legal process, to investigate or remedy a violation of our policies, or to protect the rights, property, and safety of others, we may share your information as allowed or required by law.</p>

                <h3>4.2 Public content</h3>
                <p>Your name, profile picture, level, points, leaderboard position, public posts, and comments are visible to other users on the website and in the App. Messages you send in chats and support tickets are visible only to the people in that conversation.</p>

                <h3>4.3 What we do not do</h3>
                <p>We do not sell your personal information. We do not share your email address or password with other users.</p>

                <h2>5. Security of Your Information</h2>
                <p>We use administrative, technical, and physical security measures to help protect your personal information. Passwords are stored in a protected form, and connections to the website and App API use HTTPS. No method of transmission or storage is fully secure. Keep your password private, and tell us at once if you think someone else has used your account.</p>

                <h2>6. Data Retention</h2>
                <p>We keep your account data while your account is open. We keep quiz results, points, and payment records as long as needed to provide the service and to meet legal, tax, and accounting rules. When your account is closed, we delete or anonymise your personal data as described in section 7. We may keep limited records where the law requires it.</p>

                <h2>7. Account Deletion</h2>
                <p>You can ask us to close your account and delete your data at any time.</p>
                <ul>
                    <li><strong>In the App:</strong> open Settings, stay on the Profile tab, scroll to <em>Close your account</em>, and tap <em>Request deactivation</em>. Then tap <em>Email the support team</em> to send us the request from your email address.</li>
                    <li><strong>On the website or if you cannot enter the App:</strong> send us a message on our <a href="<?php echo SITE_URL; ?>/contact.php">contact page</a>, or send a support ticket inside the App under More, then Contact support, and write &ldquo;Delete my account&rdquo;.</li>
                </ul>
                <p>A person on our team checks each request first, so an account is never closed by mistake. We may ask you to confirm from the email address on the account. When the request is approved, we delete your account and the data linked to it, including your profile, picture, uploaded materials, posts, messages, points, battles, and certificates. This cannot be undone. Some records may be kept only where the law requires it, and payment records are kept by our payment provider under its own rules.</p>

                <h2>8. Your Rights and Choices</h2>
                <ul>
                    <li>Ask for a copy of the personal data we hold about you</li>
                    <li>Correct wrong details in your profile and settings</li>
                    <li>Ask us to delete your account and data (section 7)</li>
                    <li>Turn notifications off in the App or in your device settings</li>
                    <li>Turn off personalised ads or reset your advertising ID in your device settings</li>
                    <li>Refuse a permission and still use the features that do not need it</li>
                </ul>
                <p>To use any of these rights, use the contact button below.</p>

                <h2>9. Policy for Children</h2>
                <p>We do not knowingly collect information from or market to children under the age of 13. If you become aware that a child under 13 has given us data, please contact us using the contact button below and we will delete it.</p>

                <h2>10. Changes to This Policy</h2>
                <p>We may update this policy from time to time. When we make a change, we update the date at the top of this page. If the change is important, we will tell you in the App or on the website. Please read this page again now and then.</p>

                <h2>11. Contact Us</h2>
                <div class="contact-box">
                    <h4 class="fw-bold mb-3">Have questions about this policy?</h4>
                    <p class="mb-4">If you have questions or comments about this policy, or want to use any of your rights, send us a message on our contact page. You can also send a support ticket inside the App, under More, then Contact support. We reply to every message.</p>
                    <a href="<?php echo SITE_URL; ?>/contact.php" class="btn btn-success rounded-pill px-4 py-2 fw-semibold">
                        <i class="fas fa-envelope me-2"></i>Contact Us
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

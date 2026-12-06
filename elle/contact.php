<?php
require_once __DIR__ . '/includes/functions.php';

$subjects = [
    'order'         => 'ORDER / DELIVERY',
    'product'       => 'PRODUCT QUESTION',
    'return'        => 'RETURN / EXCHANGE',
    'collaboration' => 'COLLABORATION',
    'other'         => 'OTHER',
];

$user   = current_user();
$errors = [];

// Form values (prefilled for signed-in users, or from ?subject=order)
$name    = $user['full_name'] ?? '';
$email   = $user['email'] ?? '';
$subject = $_GET['subject'] ?? '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = $_POST['subject'] ?? '';
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || mb_strlen($name) > 100) {
        $errors['name'] = 'Please enter your name (max 100 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if (!isset($subjects[$subject])) {
        $errors['subject'] = 'Please choose a topic.';
    }
    if (mb_strlen($message) < 10 || mb_strlen($message) > 3000) {
        $errors['message'] = 'Message must be between 10 and 3000 characters.';
    }

    if (!$errors) {
        // 1) Save the inquiry so the admin can read it in the panel
        $stmt = db()->prepare(
            'INSERT INTO inquiries (user_id, name, email, subject, message) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$user['id'] ?? null, $name, $email, $subjects[$subject], $message]);

        // 2) Also email it (mail() needs a configured mail server; the inquiry is saved either way)
        $headers = "From: " . INQUIRY_EMAIL . "\r\n"
                 . "Reply-To: " . str_replace(["\r", "\n"], '', $email) . "\r\n"
                 . "Content-Type: text/plain; charset=UTF-8";
        $body = "Name: $name\nEmail: $email\nTopic: {$subjects[$subject]}\n\n$message";
        @mail(INQUIRY_EMAIL, 'ÉLLE inquiry: ' . $subjects[$subject], $body, $headers);

        flash('success', 'Message sent! We will get back to you as soon as we can.');
        redirect('contact.php');
    }
}

$pageTitle = 'ÉLLE® — Contact Us';
$pageCss   = ['contact.css'];
include __DIR__ . '/includes/header.php';
?>

    <main>

        <!-- CONTACT HERO -->
        <section class="contact-hero">
            <div class="contact-hero-left">
                <p class="contact-label">ÉLLE / CONTACT</p>

                <h1>LET'S<br><span>TALK.</span></h1>

                <p class="contact-intro"><?= e(content('contact_intro')) ?></p>
            </div>

            <div class="contact-hero-right">
                <div class="contact-number">04</div>
                <p>ÉLLE® CUSTOMER CARE</p>
            </div>
        </section>


        <!-- CONTACT INFORMATION -->
        <section class="contact-info-section">
            <div class="contact-info-heading">
                <div>
                    <p class="section-label">GET IN TOUCH</p>
                    <h2>WE'RE<br><span>LISTENING.</span></h2>
                </div>
            </div>

            <div class="contact-info-grid">

                <div class="contact-info-card">
                    <span class="contact-card-number">01</span>
                    <h3>EMAIL</h3>
                    <p>For questions, orders, collaborations, and everything in between.</p>
                    <a href="mailto:<?= e(content('contact_email')) ?>"><?= e(content('contact_email')) ?> →</a>
                </div>

                <div class="contact-info-card">
                    <span class="contact-card-number">02</span>
                    <h3>SOCIALS</h3>
                    <p>Follow ÉLLE for new drops, fashion inspo, and behind the scenes.</p>
                    <a href="<?= e(content('contact_instagram', '#')) ?>" target="_blank" rel="noopener">INSTAGRAM →</a>
                </div>

                <div class="contact-info-card">
                    <span class="contact-card-number">03</span>
                    <h3>CUSTOMER CARE</h3>
                    <p><?= content_html('contact_hours') ?></p>
                    <span class="contact-card-note">WE'LL GET BACK TO YOU AS SOON AS WE CAN.</span>
                </div>

            </div>
        </section>


        <!-- CONTACT FORM -->
        <section class="contact-form-section" id="inquiry">
            <div class="contact-form-heading">
                <p class="section-label">SEND US A MESSAGE</p>
                <h2>SAY<br><span>HELLO.</span></h2>
                <p>Fill out the form and our team will get back to you.</p>
            </div>

            <form id="contactForm" method="post" action="<?= url('contact.php#inquiry') ?>" novalidate>
                <?= csrf_field() ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="contactName">YOUR NAME_</label>
                        <input type="text" id="contactName" name="name" placeholder="ENTER YOUR NAME"
                               value="<?= e($name) ?>" maxlength="100" required>
                        <?php if (isset($errors['name'])): ?><span class="error-text"><?= e($errors['name']) ?></span><?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="contactEmail">YOUR EMAIL_</label>
                        <input type="email" id="contactEmail" name="email" placeholder="ENTER YOUR EMAIL"
                               value="<?= e($email) ?>" required>
                        <?php if (isset($errors['email'])): ?><span class="error-text"><?= e($errors['email']) ?></span><?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="contactSubject">SUBJECT_</label>
                    <select id="contactSubject" name="subject" required>
                        <option value="">SELECT A TOPIC</option>
                        <?php foreach ($subjects as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $subject === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['subject'])): ?><span class="error-text"><?= e($errors['subject']) ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="contactMessage">MESSAGE_</label>
                    <textarea id="contactMessage" name="message" rows="7" maxlength="3000"
                              placeholder="WRITE YOUR MESSAGE HERE..." required><?= e($message) ?></textarea>
                    <?php if (isset($errors['message'])): ?><span class="error-text"><?= e($errors['message']) ?></span><?php endif; ?>
                </div>

                <button type="submit" class="contact-submit">SEND MESSAGE →</button>
            </form>
        </section>


        <!-- BIG STATEMENT -->
        <section class="contact-statement">
            <p>ÉLLE / ALWAYS ONLINE</p>
            <h2>DON'T BE<br><span>A STRANGER.</span></h2>
        </section>

    </main>

<?php include __DIR__ . '/includes/footer.php'; ?>

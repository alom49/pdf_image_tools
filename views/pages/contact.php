<div class="container" style="padding-bottom:48px;max-width:960px;">
    <?php require VIEWS_PATH . '/components/breadcrumbs.php'; ?>

    <div style="margin-bottom:24px;">
        <h1 style="font-size:clamp(1.85rem,3.2vw,2.4rem);font-weight:800;">Contact Us</h1>
        <p style="color:var(--text-muted);max-width:640px;margin:0;">Questions, feedback, bug reports, or tool requests? Send us a message and our team will respond promptly.</p>
    </div>

    <div class="content-layout">
        <div class="prose-card">
            <form action="/contact" method="post" novalidate>
                <?= \App\Services\Csrf::field('contact') ?>
                <!-- Honeypot spam trap -->
                <div style="position:absolute;left:-9999px;" aria-hidden="true">
                    <label>Website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label>
                </div>

                <div class="form-group">
                    <label for="contact-name">Your Name</label>
                    <input type="text" id="contact-name" name="name" class="form-control" value="<?= e($old['name'] ?? '') ?>" required maxlength="100" placeholder="Jane Doe">
                    <?php if (!empty($errors['name'])): ?><small style="color:var(--danger);"><?= e($errors['name']) ?></small><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="contact-email">Email Address</label>
                    <input type="email" id="contact-email" name="email" class="form-control" value="<?= e($old['email'] ?? '') ?>" required placeholder="you@example.com">
                    <?php if (!empty($errors['email'])): ?><small style="color:var(--danger);"><?= e($errors['email']) ?></small><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="contact-subject">Subject</label>
                    <input type="text" id="contact-subject" name="subject" class="form-control" value="<?= e($old['subject'] ?? '') ?>" required maxlength="160" placeholder="Feature suggestion or support question">
                    <?php if (!empty($errors['subject'])): ?><small style="color:var(--danger);"><?= e($errors['subject']) ?></small><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="contact-message">Message</label>
                    <textarea id="contact-message" name="message" class="form-control" rows="6" required maxlength="4000" placeholder="Tell us how we can help..."><?= e($old['message'] ?? '') ?></textarea>
                    <?php if (!empty($errors['message'])): ?><small style="color:var(--danger);"><?= e($errors['message']) ?></small><?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="margin-top:8px;">Send Message</button>
            </form>
        </div>

        <aside>
            <div class="prose-card" style="padding:22px;">
                <h3 style="margin-top:0;font-size:1.05rem;">Support Information</h3>
                <p style="font-size:0.9rem;">Please include your browser name, file type, and approximate file size when reporting a tool issue.</p>
                <?php $email = setting('contact_email', ''); if ($email !== ''): ?>
                <p style="font-size:0.9rem;margin-bottom:0;"><strong>Email:</strong><br><?= e($email) ?></p>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>

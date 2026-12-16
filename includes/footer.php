<?php
/** includes/footer.php  -  closes what header.php opened, prints a compact Ink & Leaf forest-green footer and loads JavaScript. */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }
$pageScripts = $pageScripts ?? [];
$footerRole = user_role();
?>
        </main>
        <footer class="site-footer">
            <div class="footer-inner">
                <div class="footer-brand-wrap">
                    <span class="footer-brand-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                    </span>
                    <span class="footer-brand-name"><?= e(APP_NAME) ?></span>
                </div>

                <nav class="footer-nav" aria-label="Footer navigation">
<?php if ($footerRole === 'member'): ?>
                    <a href="<?= e(url('member/dashboard.php')) ?>">Home</a>
                    <a href="<?= e(url('member/catalog.php')) ?>">Catalog</a>
                    <a href="<?= e(url('member/my_loans.php')) ?>">My Loans</a>
                    <a href="<?= e(url('member/my_reservations.php')) ?>">Reservations</a>
                    <a href="<?= e(url('member/my_history.php')) ?>">History</a>
<?php elseif ($footerRole === 'admin'): ?>
                    <a href="<?= e(url('admin/dashboard.php')) ?>">Dashboard</a>
                    <a href="<?= e(url('admin/books/index.php')) ?>">Books</a>
                    <a href="<?= e(url('admin/categories/index.php')) ?>">Categories</a>
                    <a href="<?= e(url('admin/members/index.php')) ?>">Members</a>
                    <a href="<?= e(url('admin/dsa_lab/index.php')) ?>">DSA Lab</a>
<?php else: ?>
                    <a href="<?= e(url('auth/login.php')) ?>">Member Sign In</a>
                    <a href="<?= e(url('auth/admin_login.php')) ?>">Librarian Portal</a>
                    <a href="<?= e(url('auth/register.php')) ?>">Register</a>
<?php endif; ?>
                </nav>

                <div class="footer-copy">
                    &copy; <?= date('Y') ?> <?= e(APP_SHORT_NAME) ?><span class="footer-gold-dot">&bull;</span>ITC 104 DSA Project
                </div>
            </div>
        </footer>
    </div><!-- /.main-wrap -->
</div><!-- /.app-shell -->

<script>window.APP = { baseUrl: <?= json_encode(BASE_URL) ?> };</script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($pageScripts as $_lmsJs): ?>
<script src="<?= e(asset($_lmsJs)) ?>"></script>
<?php endforeach; ?>
</body>
</html>

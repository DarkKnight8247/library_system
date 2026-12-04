<?php
/** includes/footer.php  -  closes what header.php opened, prints the footer and loads JavaScript. */
if (!defined('BASE_PATH')) { http_response_code(403); exit('Direct access not allowed.'); }
$pageScripts = $pageScripts ?? [];
?>
        </main>
        <footer class="footer">
            <?= e(APP_NAME) ?> &middot; ITC 104 Data Structures and Algorithms Final Project &middot; &copy; <?= date('Y') ?>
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

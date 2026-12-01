</main>

<footer class="site-footer">
    <p>&copy; <?= e(FIRST_NAME) ?> <?= e(LAST_NAME) ?>, <?= e(PROGRAM) ?>, <?= e(SEMESTER) ?>, <?= e(STUDENT_ID) ?>, <?= e(YEAR) ?></p>
    <p>Student coursework project. Not the official website of <?= e(ORG_NAME) ?>.</p>
</footer>
<?php if (is_logged_in()): ?></div><?php endif; ?>

<dialog id="confirm-dialog">
    <h2>Please confirm</h2>
    <p id="confirm-text"></p>
    <div class="actions">
        <button type="button" class="btn btn-secondary" data-cancel>Cancel</button>
        <button type="button" class="btn btn-danger" data-ok>Yes, continue</button>
    </div>
</dialog>
</body>
</html>

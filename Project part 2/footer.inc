<?php /* footer.inc | Bui The Vinh | Closes main landmark and renders shared site footer */ ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <ul class="site-footer__links">
                <li><a href="https://cos10026appliedwebproject.atlassian.net/jira/software/projects/SCRUM/boards/1" target="_blank" rel="noopener noreferrer">Jira project (opens in a new tab)</a></li>
                <li><a href="https://github.com/106214700/jarviSONy" target="_blank" rel="noopener noreferrer">GitHub repository (opens in a new tab)</a></li>
                <li><a href="mailto:info@pedapigogylearn.com">info@pedapigogylearn.com</a></li>
<?php if (!(function_exists('is_logged_in') && is_logged_in())): ?>
                <li><a href="login.php">Manager login</a></li>
<?php endif; ?>
            </ul>
            <p class="site-footer__respect">Pedapigogy Learn encourages applications from Aboriginal and Torres Strait Islander peoples.</p>
            <p class="site-footer__copy">&copy; 2026 Pedapigogy Learn. Student project for COS10026, group jarviSONy. Fictional company.</p>
        </div>
    </footer>
</body>

</html>

<?php 
$current_page = basename($_SERVER['PHP_SELF']); 
$is_logged_in = isset($_SESSION['user']);
?>
<nav class="navigation js-nav">
    <div class="container navigation__container">
        <a class="navigation__logo" href="./">Santa Matilda</a>
        <div class="navigation__links">
            <a class="navigation__link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>" href="./">Home</a>
            <a class="navigation__link <?php echo $current_page === 'services.php' ? 'active' : ''; ?>" href="./services.php">Services</a>
            <a class="navigation__link <?php echo $current_page === 'about.php' ? 'active' : ''; ?>" href="./about.php">About</a>
            <a class="navigation__link <?php echo $current_page === 'contact.php' ? 'active' : ''; ?>" href="./contact.php">Contact</a>
        </div>
        <div class="navigation__buttons">
            <?php if ($is_logged_in): ?>
                <a class="button button--white" href="./dashboard/">Dashboard</a>
                <a class="button" href="./config/logout.php">Logout</a>
            <?php else: ?>
                <a class="button button--white" href="./login.php">Login</a>
                <a class="button" href="./register.php">Sign Up</a>
            <?php endif; ?>
        </div>
        <div class="navigation__menubar">
            <div class="navigation__menubar-line"></div>
        </div>
    </div>
</nav>
<nav class="navigation__menu">
    <div class="container">
        <a class="navigation__link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>" href="./">Home</a>
        <a class="navigation__link <?php echo $current_page === 'services.php' ? 'active' : ''; ?>" href="./services.php">Services</a>
        <a class="navigation__link <?php echo $current_page === 'about.php' ? 'active' : ''; ?>" href="./about.php">About</a>
        <a class="navigation__link <?php echo $current_page === 'contact.php' ? 'active' : ''; ?>" href="./contact.php">Contact</a>
        <div class="navigation__menu-btns">
            <?php if ($is_logged_in): ?>
                <a class="button button--white" href="../dashboard/">Dashboard</a>
                <a class="button" href="./config/logout.php">Logout</a>
            <?php else: ?>
                <a class="button button--white" href="../login.php">Login</a>
                <a class="button" href="./register.php">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const menubar = document.querySelector(".navigation__menubar");
        const menu = document.querySelector(".navigation__menu");
        if (menubar) {
            menubar.addEventListener('click', ()=> {
                menubar.classList.toggle('toggle');
                menu.classList.toggle('menutoggle');
            });
        }
    });
</script>
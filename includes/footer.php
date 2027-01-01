</div>
</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div><a class="logo" href="index.php">Book<span>Nest</span></a>
            <p>Your simple online destination for books that matter.</p>
        </div>
        <div>
            <h4>Explore</h4><a href="books.php">All Books</a><a href="cart.php">Shopping Cart</a><a href="orders.php">My
                Orders</a>
        </div>
        <div>
            <h4>Contact</h4>
            <p>Banepa, Nepal<br>+977 9823198253<br>hello@booknest.test</p>
        </div>
    </div>
    <p class="copyright">© <?= date('Y') ?> BookNest. BCA 4th Semester Project.</p>
</footer>
<script src="javascript/script.js?v=<?= filemtime(__DIR__ . '/../javascript/script.js') ?>"></script>
<script src="javascript/address.js"></script>
</body>
</html>
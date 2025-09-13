<?php
require 'includes/config.php';
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Farewell Pass - Register</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="container">
    <h1>Farewell Event - Student Registration</h1>
    <form id="regForm" action="register.php" method="post">
      <label>Name</label><input type="text" name="name" required>
      <label>Email</label><input type="email" name="email" required>
      <label>Phone</label><input type="text" name="phone" required>
      <label>Department</label><input type="text" name="department">
      <label>Year</label><input type="text" name="year">
      <button type="submit">Register & Pay</button>
    </form>
  </div>
  <script src="assets/js/script.js"></script>
</body>
</html>

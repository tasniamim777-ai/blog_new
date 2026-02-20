<?php

require_once 'config/database.php';

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>My Personal Blog</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <link rel="stylesheet" href="style.css">

</head>

<body>

    <nav class="navbar">

        <div class="nav-container">

            <a href="index.php" class="nav-brand">

                <i class="fas fa-blog"></i> My Personal Blog

            </a>

           

            <div class="nav-search">

                <form action="search.php" method="GET">

                    <input type="text" name="q" placeholder="Search posts..." required>

                    <button type="submit"><i class="fas fa-search"></i></button>

                </form>

            </div>

           

            <ul class="nav-menu">

                <li><a href="index.php"><i class="fas fa-home"></i> Home</a></li>

               

                <?php

                // Get all categories for dropdown

                try {

                    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");

                    $categories = $stmt->fetchAll();

                } catch(Exception $e) {

                    $categories = [];

                }

               

                if(!empty($categories)):

                ?>

                <li class="dropdown">

                    <a href="#"><i class="fas fa-list"></i> Categories <i class="fas fa-chevron-down"></i></a>

                    <ul class="dropdown-menu">

                        <?php foreach($categories as $category): ?>

                        <li><a href="category.php?slug=<?php echo $category['slug']; ?>"><?php echo htmlspecialchars($category['name']); ?></a></li>

                        <?php endforeach; ?>

                    </ul>

                </li>

                <?php endif; ?>

               

                <?php if(isset($_SESSION['user_id'])): ?>

                    <li class="dropdown">

                        <a href="#">

                            <img src="<?php echo $_SESSION['profile_pic'] ?? 'uploads/default-profile.png'; ?>" alt="Profile" class="nav-profile-img">

                            <?php echo htmlspecialchars($_SESSION['username']); ?>

                            <i class="fas fa-chevron-down"></i>

                        </a>

                        <ul class="dropdown-menu">

                            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>

                            <li><a href="profile.php?username=<?php echo urlencode($_SESSION['username']); ?>"><i class="fas fa-user"></i> Profile</a></li>

                            <li><a href="create-post.php"><i class="fas fa-plus-circle"></i> Create Post</a></li>

                            <li><a href="saved-posts.php"><i class="fas fa-bookmark"></i> Saved Posts</a></li>

                            <li><hr></li>

                            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>

                        </ul>

                    </li>

                <?php else: ?>

                    <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>

                    <li><a href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>

                <?php endif; ?>

            </ul>

           

            <div class="mobile-menu-btn">

                <i class="fas fa-bars"></i>

            </div>

        </div>

    </nav>

   

    <div class="container">
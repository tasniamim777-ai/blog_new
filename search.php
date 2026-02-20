<?php
require __DIR__ . '/config/database.php';

// Search value
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (!$query) {
    die("No search keyword provided.");
}

$search_term = "%" . $query . "%";

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1);
$offset = ($page - 1) * $limit;

// ================== MAIN QUERY ==================
$sql = "SELECT p.*, 
               u.username, 
               u.profile_pic,
               c.name as category_name,
               c.slug as category_slug,
               COUNT(DISTINCT l.id) as like_count,
               COUNT(DISTINCT com.id) as comment_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN likes l ON p.id = l.post_id
        LEFT JOIN comments com ON p.id = com.post_id
        WHERE p.status = 'published'
        AND (p.title LIKE :search 
             OR p.content LIKE :search 
             OR u.username LIKE :search)
        GROUP BY p.id
        ORDER BY p.created_at DESC
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':search', $search_term, PDO::PARAM_STR);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ================== COUNT TOTAL ==================
$count_sql = "SELECT COUNT(*) 
              FROM posts p
              JOIN users u ON p.user_id = u.id
              WHERE p.status = 'published'
              AND (p.title LIKE :search 
                   OR p.content LIKE :search 
                   OR u.username LIKE :search)";

$count_stmt = $pdo->prepare($count_sql);
$count_stmt->bindValue(':search', $search_term, PDO::PARAM_STR);
$count_stmt->execute();
$total_posts = $count_stmt->fetchColumn();

$total_pages = ceil($total_posts / $limit);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Search Results</title>
    <style>
        mark {
            background: yellow;
            padding: 2px;
        }
    </style>
</head>
<body>

<h2>Search Results for "<?php echo htmlspecialchars($query); ?>"</h2>

<?php if ($results): ?>
    <?php foreach ($results as $post): ?>

        <?php
        $title = htmlspecialchars($post['title']);
        $title = preg_replace("/(" . preg_quote($query, '/') . ")/i", "<mark>$1</mark>", $title);
        ?>

        <div style="margin-bottom:30px; border-bottom:1px solid #ccc; padding-bottom:15px;">
            <h3><?php echo $title; ?></h3>

            <?php if (!empty($post['image_path'])): ?>
                <img src="<?php echo htmlspecialchars($post['image_path']); ?>" width="200">
            <?php endif; ?>

            <p>
                By <?php echo htmlspecialchars($post['username']); ?> |
                Category: <?php echo htmlspecialchars($post['category_name']); ?>
            </p>

            <p>
                ❤️ <?php echo $post['like_count']; ?> Likes |
                💬 <?php echo $post['comment_count']; ?> Comments
            </p>
        </div>

    <?php endforeach; ?>
<?php else: ?>
    <p>No results found.</p>
<?php endif; ?>

<!-- ================= Pagination ================= -->
<div>
<?php for ($i = 1; $i <= $total_pages; $i++): ?>
    <a href="?q=<?php echo urlencode($query); ?>&page=<?php echo $i; ?>">
        <?php echo $i; ?>
    </a>
<?php endfor; ?>
</div>

</body>
</html>
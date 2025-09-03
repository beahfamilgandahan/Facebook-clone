<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Handle post submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['post_content'])) {
    $content = trim($_POST['post_content']);
    if (!empty($content)) {
        $sql = "INSERT INTO posts (user_id, content) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $_SESSION['user_id'], $content);
        $stmt->execute();
    }
}

// Handle post deletion
if (isset($_GET['delete'])) {
    $post_id = intval($_GET['delete']);

    // Make sure the post belongs to the logged-in user
    $sql = "DELETE FROM posts WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $post_id, $_SESSION['user_id']);
    $stmt->execute();

    // Refresh page so the deleted post disappears immediately
    header("Location: welcome.php");
    exit;
}

// Handle likes
if (isset($_POST['like_post_id'])) {
    $post_id = $_POST['like_post_id'];
    $sql = "SELECT * FROM likes WHERE user_id = ? AND post_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $_SESSION['user_id'], $post_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        $sql = "INSERT INTO likes (user_id, post_id) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $_SESSION['user_id'], $post_id);
        $stmt->execute();
    } else {
        $sql = "DELETE FROM likes WHERE user_id = ? AND post_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $_SESSION['user_id'], $post_id);
        $stmt->execute();
    }
}

// Handle comments
if (isset($_POST['comment_post_id']) && !empty(trim($_POST['comment_content']))) {
    $post_id = $_POST['comment_post_id'];
    $comment = trim($_POST['comment_content']);
    $sql = "INSERT INTO comments (user_id, post_id, content) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iis", $_SESSION['user_id'], $post_id, $comment);
    $stmt->execute();
}

// Fetch all posts
$sql = "SELECT posts.id AS post_id, posts.content, posts.created_at, users.username 
        FROM posts 
        JOIN users ON posts.user_id = users.id 
        ORDER BY posts.created_at DESC";
$posts = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome</title>
    <style>
        body { 
          margin: 0; 
          font-family: Arial, sans-serif; 
          background: #f0f2f5; 
        }
        .navbar { 
          background: #1877f2; 
          padding: 15px; 
          color: white; 
          display: flex; 
          justify-content: space-between; 
        }
        .container { 
          margin: 20px auto; 
          width: 500px; 
        }
        .post-box, .post, .comment { 
          background: #fff; 
          padding: 15px; 
          border-radius: 10px; 
          box-shadow: 0 4px 10px rgba(0,0,0,0.1); 
          margin-bottom: 15px; 
        }
        textarea, input { 
          width: 100%; 
          padding: 10px; 
          border-radius: 6px; 
          border: 1px solid #ddd; 
          font-size: 14px;
          box-sizing: border-box;
        }
        button { 
          margin-top: 8px; 
          padding: 8px 12px; 
          border: none; 
          border-radius: 6px; 
          background: #1877f2; 
          color: white; 
          cursor: pointer; 
        }
        button:hover { 
          background: #166fe5; 
        }
        .username { 
          font-weight: bold; 
          color: #1877f2; 
        }
        .date { 
          font-size: 12px; 
          color: gray; 
        }
        .content { 
          margin: 10px 0; 
          font-size: 15px; 
        }
        .actions { 
          margin-top: 10px; 
        }
        .like-btn { 
          background: #e4e6eb; 
          color: #050505; 
          font-size: 14px; 
        }
        .like-btn:hover { 
          background: #d8dadf; 
        }
        .comment { 
          margin-top: 8px; 
          background: #f9f9f9; 
        }
        .comment .username { 
          color: #333; 
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>facebook</h1>
        <a href="logout.php" style="color:white;">Logout</a>
    </div>

    <div class="container">
        <!-- Create Post -->
        <div class="post-box">
            <form method="post">
                <textarea name="post_content" rows="3" placeholder="What's on your mind, <?php echo $_SESSION['username']; ?>?" required></textarea>
                <button type="submit">Post</button>
            </form>
        </div>

        <!-- Feed -->
<?php while ($post = $posts->fetch_assoc()): ?>
    <div class="post">
        <div class="username"><?php echo htmlspecialchars($post['username']); ?></div>
        <div class="date"><?php echo $post['created_at']; ?></div>
        <div class="content"><?php echo nl2br(htmlspecialchars($post['content'])); ?></div>

        <!-- DELETE button: Only show if it's the logged-in user's post -->
        <?php if ($post['username'] === $_SESSION['username']): ?>
            <a href="welcome.php?delete=<?php echo $post['post_id']; ?>" 
               onclick="return confirm('Are you sure you want to delete this post?');" 
               style="color: red; text-decoration: none; font-size: 14px;">
                🗑️ Delete
            </a>
        <?php endif; ?>

        <!-- Likes -->
        <?php
        $sql = "SELECT COUNT(*) AS like_count FROM likes WHERE post_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $post['post_id']);
        $stmt->execute();
        $like_count = $stmt->get_result()->fetch_assoc()['like_count'];

        $sql = "SELECT * FROM likes WHERE post_id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $post['post_id'], $_SESSION['user_id']);
        $stmt->execute();
        $liked = $stmt->get_result()->num_rows > 0;
        ?>
        <form method="post" class="actions">
            <input type="hidden" name="like_post_id" value="<?php echo $post['post_id']; ?>">
            <button type="submit" class="like-btn"><?php echo $liked ? "Unlike" : "Like"; ?> (<?php echo $like_count; ?>)</button>
        </form>

        <!-- Comments -->
        <?php
        $sql = "SELECT comments.content, comments.created_at, users.username 
                FROM comments 
                JOIN users ON comments.user_id = users.id 
                WHERE comments.post_id = ? 
                ORDER BY comments.created_at ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $post['post_id']);
        $stmt->execute();
        $comments = $stmt->get_result();
        ?>
        <div class="comments">
            <?php while ($comment = $comments->fetch_assoc()): ?>
                <div class="comment">
                    <div class="username"><?php echo htmlspecialchars($comment['username']); ?></div>
                    <div class="date"><?php echo $comment['created_at']; ?></div>
                    <div class="content"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></div>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Add Comment -->
        <form method="post">
            <input type="hidden" name="comment_post_id" value="<?php echo $post['post_id']; ?>">
            <input type="text" name="comment_content" placeholder="Write a comment..." required>
            <button type="submit">Comment</button>
        </form>
    </div>
<?php endwhile; ?>
    </div>
</body>
</html>
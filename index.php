<?php
require 'session_config.php';
require __DIR__ . '/connect.php';
require_once __DIR__ . '/functions.php';

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'c.Title LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($filter !== '') {
    $where[] = 'c.Level = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM `Course` c';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT c.CourseID, c.Title, c.Description, c.ImageURL, c.ImageAlt, c.Level, c.Length, c.CategoryID, c.image'
     . $fromSql . $whereSql
     . ' ORDER BY c.CourseID DESC LIMIT :limit OFFSET :offset';
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$courses = $stmt->fetchAll();

$levelsStmt = $pdo->query(
    'SELECT DISTINCT Level FROM `Course` WHERE Level IS NOT NULL AND Level <> "" ORDER BY Level ASC'
);
$levels = $levelsStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html>
<head>
	<title>This is a website</title>
	<link rel="stylesheet" href="Workshop1.css">
</head>
<body>

	<header>
		<h1>This is a website</h1>
		<p>Simple student learning resource page for Workshop 5</p>
	</header>

	<nav>
		<a href="#intro">Intro</a> |
		<a href="#courses">Courses</a> |
		<a href="#resources">Resources</a> |
		<a href="#media">Media</a> |
		<a href="add.php">Add Course</a> |
		<?php if (isset($_SESSION['user_id'])): ?>
			<span>Hello, <?= htmlspecialchars($_SESSION['username']) ?></span> |
			<a href="logout.php">Logout</a>
		<?php else: ?>
			<a href="login.php">Login</a> |
			<a href="register.php">Register</a>
		<?php endif; ?>
	</nav>

	<div class="main-layout">
		<main>
			<section id="intro">
				<h2>Introduction</h2>
				<p>welcome to my website this is a simple website made for workshop1 this is very simple this website contains image and videos with basic css</p>
				<ul>
					<li>HTML and CSS study notes</li>
					<li>Beginner coding guides</li>
					<li>Lecture videos and audio tips</li>
				</ul>
			</section>

			<section id="courses">
				<h2>Full Stack</h2>

				<form method="get" action="index.php">
					<input type="search" name="q" placeholder="Search"
					       value="<?= htmlspecialchars($search) ?>">

					<select name="filter">
						<option value="">All</option>
						<?php foreach ($levels as $levelOption): ?>
							<option value="<?= htmlspecialchars($levelOption) ?>"<?= $filter === $levelOption ? ' selected' : '' ?>>
								<?= htmlspecialchars($levelOption) ?>
							</option>
						<?php endforeach; ?>
					</select>

					<button type="submit">Search</button>
					<a href="index.php">Reset</a>
				</form>

				<div class="card-row">
					<?php if (!$courses): ?>
						<p>No records found.</p>
					<?php endif; ?>

					<?php foreach ($courses as $course): ?>
						<div class="card">
							<h3><?= htmlspecialchars($course['Title']) ?></h3>
							<p><?= htmlspecialchars($course['Description'] ?? '') ?></p>

							<?php if (!empty($course['image'])): ?>
								<img src="uploads/<?= rawurlencode($course['image']) ?>" alt="<?= htmlspecialchars($course['ImageAlt'] ?? $course['Title']) ?>">
							<?php elseif (!empty($course['ImageURL'])): ?>
								<img src="<?= htmlspecialchars($course['ImageURL']) ?>" alt="<?= htmlspecialchars($course['ImageAlt'] ?? $course['Title']) ?>">
							<?php endif; ?>

							<?php if (!empty($course['Level']) || !empty($course['Length'])): ?>
								<p>
									<?= htmlspecialchars($course['Level'] ?? '') ?>
									<?php if (!empty($course['Level']) && !empty($course['Length'])): ?> · <?php endif; ?>
									<?php if (!empty($course['Length'])): ?>
										<?= (int) $course['Length'] ?> weeks
									<?php endif; ?>
								</p>
							<?php endif; ?>

							<p>
								<a href="edit.php?id=<?= (int) $course['CourseID'] ?>">Edit</a> |
								<a href="delete.php?id=<?= (int) $course['CourseID'] ?>">Delete</a>
							</p>
						</div>
					<?php endforeach; ?>
				</div>

				<nav class="pagination">
				<?php
				for ($i = 1; $i <= $totalPages; $i++) {
				    $linkParams = ['page' => $i];

				    if ($search !== '') {
				        $linkParams['q'] = $search;
				    }
				    if ($filter !== '') {
				        $linkParams['filter'] = $filter;
				    }
				    $url = 'index.php?' . http_build_query($linkParams);

				    echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
				}
				?>
				</nav>
			</section>

			<section id="resources">
				<h2>Study Materials</h2>
				<div class="resource">
					<div>
						<h3>HTML Sheet</h3>
						<p>Quick list of semantic tags like header, nav, main, section, and footer.</p>
					</div>

					<div>
						<h3>CSS Layout Notes</h3>
						<p>How to use CSS Flexbox, Grid, and media queries.</p>
					</div>
				</div>
			</section>

			<section id="media">
				<h2>Images, Video and Audio</h2>

				<div class="media-box">
					<img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=600" alt="Students studying together with laptops">
					<p>Students working together on Workshop 1.</p>
				</div>

				<h3>Sample Video</h3>
				<video controls width="400" src="https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4">
					Your browser does not support the video tag.
				</video>

				<h3>Sample Audio</h3>
				<audio controls src="https://www.w3schools.com/html/horse.mp3">
					Your browser does not support the audio tag.
				</audio>
			</section>
		</main>

		<aside>
			<h3>Sidebar Notices</h3>
			<p>Reminders for Week 1 Workshop:</p>
			<ul>
				<li>Check links and closing tags</li>
				<li>Push to GitHub <b>week1</b> branch</li>
				<li>Upload with SCP to student server</li>
			</ul>
			<p><a href="https://developer.mozilla.org">MDN Web Docs</a></p>
		</aside>
	</div>

	<footer>
		<p>Week 5 Workshop - Simple Student Learning Website</p>
	</footer>

</body>
</html>
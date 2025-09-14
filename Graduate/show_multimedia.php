<?php
ob_start();
$title = "Graduate Dashboard - PathSeeker";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$user_audience = 'Graduate';
$user_id = $_SESSION['user_id'];

/**
 * Fetch content items (videos, documents, podcasts) with ratings, bookmarks, etc.
 */
function fetchContent($pdo, $type, $audience, $user_id)
{
    $sql = "
    SELECT ci.*, cc.name AS category_name,
           (SELECT COUNT(*) FROM bookmark_content b 
            WHERE b.user_id = :uid_bookmark
            AND b.content_type = ci.content_type 
            AND b.content_id = ci.content_id) AS is_bookmarked,
           COALESCE(AVG(cr.rating), 0) AS avg_rating,
           COUNT(cr.rating) AS rating_count,
           (SELECT rating FROM content_ratings 
            WHERE user_id = :uid_rating
            AND content_type = ci.content_type 
            AND content_id = ci.content_id) AS user_rating
    FROM content_items ci
    LEFT JOIN content_categories cc ON ci.category_id = cc.category_id
    LEFT JOIN content_ratings cr ON ci.content_id = cr.content_id AND cr.content_type = ci.content_type
    WHERE ci.content_type = :ctype
      AND ci.is_active = 1
      AND (ci.target_audience='All' OR ci.target_audience=:aud)
    GROUP BY ci.content_id
    ORDER BY ci.created_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'uid_bookmark' => $user_id,
        'uid_rating'   => $user_id,
        'ctype'        => $type,
        'aud'          => $audience
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Fetch tags for content
 */
function fetchContentTags($pdo, $content_id, $content_type)
{
    $stmt = $pdo->prepare("
        SELECT t.* 
        FROM content_tags t
        JOIN content_item_tags cit ON t.tag_id = cit.tag_id
        WHERE cit.content_id = :content_id AND cit.content_type = :content_type
    ");
    $stmt->execute([
        'content_id' => $content_id,
        'content_type' => $content_type
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Fetch related content for videos/documents/podcasts
 */
function fetchRelatedContent($pdo, $content_id, $content_type, $limit = 5)
{
    $stmt = $pdo->prepare("
        SELECT rc.*, cc.name AS category_name, 
               (SELECT content_type FROM content_items WHERE content_id = rc.related_content_id) AS related_content_type
        FROM related_content rc
        JOIN content_items ci ON rc.related_content_id = ci.content_id
        LEFT JOIN content_categories cc ON ci.category_id = cc.category_id
        WHERE rc.content_id = :content_id
          AND rc.content_type = :content_type
          AND ci.is_active = 1
        ORDER BY rc.relation_strength DESC
        LIMIT :limit
    ");
    $stmt->bindValue(':content_id', $content_id, PDO::PARAM_INT);
    $stmt->bindValue(':content_type', $content_type, PDO::PARAM_STR);
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Fetch transcript for videos
 */
function fetchTranscript($pdo, $video_id)
{
    $stmt = $pdo->prepare("SELECT * FROM video_transcripts WHERE video_id = :video_id");
    $stmt->execute(['video_id' => $video_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch content
$videos = fetchContent($pdo, 'video', $user_audience, $user_id);
$documents = fetchContent($pdo, 'document', $user_audience, $user_id);
$podcasts = fetchContent($pdo, 'podcast', $user_audience, $user_id);

// Fetch success stories
$storyStmt = $pdo->prepare("
    SELECT s.*, 
           (SELECT COUNT(*) FROM bookmark_content b 
            WHERE b.user_id = :uid_bookmark
              AND b.content_type = 'story' 
              AND b.content_id = s.story_id) AS is_bookmarked,
           COALESCE(AVG(cr.rating), 0) AS avg_rating,
           COUNT(cr.rating) AS rating_count,
           (SELECT rating FROM content_ratings WHERE user_id = :uid_rating
            AND content_type = 'story' 
            AND content_id = s.story_id) AS user_rating
    FROM success_stories s
    LEFT JOIN content_ratings cr ON s.story_id = cr.content_id AND cr.content_type = 'story'
    WHERE is_approved=1 
      AND (target_audience='All' OR target_audience=:aud)
    GROUP BY s.story_id
    ORDER BY created_at DESC
");
$storyStmt->execute([
    'uid_bookmark' => $user_id,
    'uid_rating'   => $user_id,
    'aud'          => $user_audience
]);
$stories = $storyStmt->fetchAll(PDO::FETCH_ASSOC);

// Now $videos, $documents, $podcasts, $stories are ready to display in your HTML
?>
<style>
    .nav-tabs .nav-link.active,
    .nav-tabs .nav-link:hover,
    .play-overlay i {
        color: var(--primary-color)
    }

    .document-icon,
    .document-meta span,
    .podcast-image {
        margin-right: 1rem
    }

    :root {
        --primary-color: #4e73df;
        --secondary-color: #6f42c1;
        --success-color: #1cc88a;
        --light-bg: #f8f9fc
    }

    .dashboard-header {
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        color: #fff;
        border-radius: 10px;
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 .25rem 1.5rem rgba(0, 0, 0, .1)
    }

    .podcast-card,
    .video-card {
        background: #fff;
        transition: transform .3s, box-shadow .3s
    }

    .dashboard-header h2 {
        margin-bottom: .25rem
    }

    .dashboard-header p {
        margin-bottom: 0
    }

    .nav-tabs {
        border-bottom: 2px solid #e3e6f0;
        margin-bottom: 2rem
    }

    .nav-tabs .nav-link {
        border: none;
        padding: .75rem 1.25rem;
        font-weight: 600;
        color: #6e707e
    }

    .nav-tabs .nav-link.active {
        border-bottom: 3px solid var(--primary-color)
    }

    .video-card {
        position: relative;
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 2rem;
        cursor: pointer;
        box-shadow: 0 .15rem 1.5rem rgba(58, 59, 69, .1)
    }

    .video-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 .5rem 2rem rgba(0, 0, 0, .15)
    }

    .video-card img {
        width: 100%;
        height: 180px;
        object-fit: cover;
        transition: transform .3s
    }

    .video-card:hover img {
        transform: scale(1.05)
    }

    .video-card .play-overlay {
        position: absolute;
        top: 27%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: rgba(255, 255, 255, .8);
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity .3s
    }

    .video-card:hover .play-overlay {
        opacity: 1
    }

    .play-overlay i {
        font-size: 24px
    }

    .video-info {
        padding: .75rem 1rem
    }

    .document-card,
    .podcast-card,
    .story-card {
        padding: 1rem;
        box-shadow: 0 .15rem 1.5rem rgba(58, 59, 69, .1)
    }

    .video-info h5 {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: .5rem
    }

    .video-info p {
        font-size: .875rem;
        color: #6e707e;
        height: 40px;
        overflow: hidden
    }

    .video-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: .5rem
    }

    .document-card,
    .podcast-image {
        align-items: center;
        border-radius: 10px;
        display: flex
    }

    .video-meta .badge {
        font-size: .7rem;
        background: var(--primary-color);
        color: #fff
    }

    .video-meta small {
        font-size: .75rem;
        color: #858796
    }

    .podcast-card {
        display: flex;
        border-radius: 10px;
        margin-bottom: 1.5rem
    }

    .podcast-card:hover,
    .story-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 .5rem 2rem rgba(0, 0, 0, .15)
    }

    .podcast-image {
        width: 100px;
        height: 100px;
        background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
        justify-content: center
    }

    .podcast-image i {
        font-size: 2rem;
        color: #fff
    }

    .document-details,
    .podcast-content {
        flex-grow: 1
    }

    .podcast-title {
        font-weight: 600;
        margin-bottom: .25rem;
        color: #5a5c69
    }

    .podcast-description {
        font-size: .875rem;
        color: #6e707e;
        margin-bottom: .5rem
    }

    .document-card {
        background: #fff;
        margin-bottom: 1rem;
        transition: transform .3s
    }

    .document-card:hover {
        transform: translateY(-3px)
    }

    .document-icon {
        width: 50px;
        height: 50px;
        background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 1.2rem
    }

    .document-title {
        font-weight: 600;
        margin-bottom: .25rem
    }

    .document-meta {
        font-size: .8rem;
        color: #858796
    }

    .story-card {
        display: flex;
        flex-direction: row;
        background: #fff;
        border-radius: 10px;
        margin-bottom: 1.5rem
    }

    .story-content {
        flex-grow: 1;
        margin-left: 1rem
    }

    .story-title {
        font-weight: 600;
        margin-bottom: .5rem;
        color: #5a5c69
    }

    .story-text {
        color: #6e707e;
        font-size: .875rem;
        line-height: 1.5;
        margin-bottom: .5rem
    }

    .story-author {
        font-size: .8rem;
        color: #858796;
        display: flex;
        align-items: center
    }

    .story-author i {
        margin-right: .25rem
    }

    .empty-state {
        text-align: center;
        padding: 2rem;
        color: #858796
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #dddfeb
    }

    .empty-state h4 {
        color: #b7b9cc;
        margin-bottom: .25rem
    }
    .rating-stars {
        color: #ffc107;
        margin-bottom: 0.5rem;
    }
    .rating-stars .far {
        color: #ddd;
    }
    .rating-count {
        font-size: 0.8rem;
        color: #6c757d;
    }
    .tag {
        display: inline-block;
        background: #e9ecef;
        padding: 0.25rem 0.5rem;
        border-radius: 15px;
        margin: 0.25rem;
        font-size: 0.8rem;
        color: #495057;
    }
    .transcript-container {
        max-height: 200px;
        overflow-y: auto;
        margin-top: 1rem;
        padding: 1rem;
        background: #f8f9fa;
        border-radius: 5px;
        border: 1px solid #dee2e6;
    }
    .related-content {
        margin-top: 2rem;
        padding-top: 1rem;
        border-top: 1px solid #dee2e6;
    }
    .related-item {
        padding: 0.5rem;
        margin-bottom: 0.5rem;
        background: #f8f9fa;
        border-radius: 5px;
        border-left: 3px solid var(--primary-color);
    }
    .player-controls {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 1rem;
        padding: 0.5rem;
        background: #f8f9fa;
        border-radius: 5px;
    }
    .playback-speed {
        padding: 0.25rem 0.5rem;
        border: 1px solid #dee2e6;
        border-radius: 3px;
        background: white;
    }
</style>


<div class="container-fluid py-4">
    <div class="dashboard-header">
        <h2 class="text-white"><i class="fas fa-video me-2"></i>Interactive Multimedia Center</h2>
        <p class="text-white">Access resources tailored for graduates with enhanced interactive features</p>
    </div>
    
    <ul class="nav nav-tabs" id="dashboardTabs" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#videos">Videos</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#documents">Documents</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#podcasts">Podcasts</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#stories">Success Stories</button></li>
    </ul>
    
    <div class="tab-content">
        <!-- Videos -->
        <div class="tab-pane fade show active" id="videos">
            <?php if (count($videos) > 0): ?>
                <div class="row">
                    <?php foreach ($videos as $video): 
                        $tags = fetchContentTags($pdo, $video['content_id'], 'video');
                        $related = fetchRelatedContent($pdo, $video['content_id'], 'video', 3);
                    ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="video-card"
                                data-content-id="<?= $video['content_id'] ?>"
                                data-content-type="video"
                                data-bs-toggle="modal"
                                data-bs-target="#videoModal<?= $video['content_id'] ?>">

                                <?php if ($video['thumbnail_path']): ?>
                                    <img src="../Admin/<?= $video['thumbnail_path'] ?>" alt="<?= htmlspecialchars($video['title']) ?>">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center bg-light" style="height:180px;">
                                        <i class="fas fa-video fa-3x text-secondary"></i>
                                    </div>
                                <?php endif; ?>

                                <div class="play-overlay"><i class="fas fa-play"></i></div>

                                <div class="video-info">
                                    <div class="d-flex justify-content-between align-items-end">
                                        <h5 class="mb-0"><?= htmlspecialchars($video['title']) ?></h5>
                                        <button class="btn btn-sm btn-outline-warning bookmark-btn"
                                            data-id="<?= $video['content_id'] ?>" data-type="video">
                                            <?php if ($video['is_bookmarked'] > 0): ?>
                                                <i class="fas fa-star text-success"></i>
                                            <?php else: ?>
                                                <i class="far fa-star text-warning"></i>
                                            <?php endif; ?>
                                        </button>
                                    </div>

                                    <!-- Rating Stars -->
                                    <div class="rating-stars" data-content-id="<?= $video['content_id'] ?>" data-type="video">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star rating-star <?= $i <= $video['user_rating'] ? 'text-warning' : '' ?>"
                                               data-rating="<?= $i ?>"></i>
                                        <?php endfor; ?>
                                        <span class="rating-count">(<?= $video['rating_count'] ?>)</span>
                                    </div>

                                    <p class="mt-2"><?= htmlspecialchars($video['description']) ?></p>

                                    <!-- Tags -->
                                    <?php if (!empty($tags)): ?>
                                        <div class="tags mb-2">
                                            <?php foreach ($tags as $tag): ?>
                                                <span class="tag"><?= htmlspecialchars($tag['name']) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="video-meta d-flex justify-content-between align-items-center">
                                        <span class="badge"><?= $video['category_name'] ?: 'Uncategorized' ?></span>
                                        <?php if ($video['duration']): ?>
                                            <small><i class="fas fa-clock"></i> <?= $video['duration'] ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Video Modal -->
                        <?php if ($video['file_path']): 
                            $transcript = fetchTranscript($pdo, $video['content_id']);
                        ?>
                            <div class="modal fade" id="videoModal<?= $video['content_id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5><?= htmlspecialchars($video['title']) ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <video id="videoPlayer<?= $video['content_id'] ?>" width="100%" controls>
                                                <source src="../Admin/<?= $video['file_path'] ?>" type="video/mp4">
                                            </video>
                                            
                                            <!-- Player Controls -->
                                            <div class="player-controls">
                                                <div>
                                                    <button class="btn btn-sm btn-outline-secondary" onclick="togglePlaybackSpeed('videoPlayer<?= $video['content_id'] ?>')">
                                                        Speed: 1x
                                                    </button>
                                                </div>
                                                <div>
                                                    <?php if ($transcript): ?>
                                                        <button class="btn btn-sm btn-outline-primary" onclick="toggleTranscript('transcript<?= $video['content_id'] ?>')">
                                                            <i class="fas fa-file-alt"></i> Transcript
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Transcript -->
                                            <?php if ($transcript): ?>
                                                <div id="transcript<?= $video['content_id'] ?>" class="transcript-container" style="display: none;">
                                                    <?= nl2br(htmlspecialchars($transcript['content'])) ?>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Related Content -->
                                            <?php if (!empty($related)): ?>
                                                <div class="related-content">
                                                    <h6>Related Content</h6>
                                                    <?php foreach ($related as $relatedItem): ?>
                                                        <div class="related-item">
                                                            <a href="#" onclick="openRelatedContent('<?= $relatedItem['related_content_type'] ?>', <?= $relatedItem['related_content_id'] ?>)">
                                                                <?= htmlspecialchars($relatedItem['title']) ?>
                                                            </a>
                                                            <small class="text-muted">(<?= ucfirst($relatedItem['related_content_type']) ?>)</small>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state"><i class="fas fa-video-slash"></i>
                    <h4>No videos available</h4>
                </div>
            <?php endif; ?>
        </div>

        <!-- Documents -->
        <div class="tab-pane fade" id="documents">
            <?php if (count($documents) > 0): ?>
                <?php foreach ($documents as $doc): 
                    $tags = fetchContentTags($pdo, $doc['content_id'], 'document');
                ?>
                    <div class="document-card" data-content-id="<?= $doc['content_id'] ?>">
                        <div class="document-icon"><i class="fas fa-file-pdf"></i></div>
                        <div class="document-details">
                            <div class="document-title"><?= htmlspecialchars($doc['title']) ?></div>
                            <div class="document-meta">
                                <span><i class="fas fa-tag"></i> <?= $doc['category_name'] ?: 'Uncategorized' ?></span>
                                <span><i class="fas fa-users"></i> <?= $doc['target_audience'] ?></span>
                            </div>
                            <!-- Rating Stars -->
                            <div class="rating-stars" data-content-id="<?= $doc['content_id'] ?>" data-type="document">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star rating-star <?= $i <= $doc['user_rating'] ? 'text-warning' : '' ?>"
                                       data-rating="<?= $i ?>"></i>
                                <?php endfor; ?>
                                <span class="rating-count">(<?= $doc['rating_count'] ?>)</span>
                            </div>
                            <!-- Tags -->
                            <?php if (!empty($tags)): ?>
                                <div class="tags mt-2">
                                    <?php foreach ($tags as $tag): ?>
                                        <span class="tag"><?= htmlspecialchars($tag['name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($doc['file_path']): ?>
                                <a href="../Admin/<?= $doc['file_path'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-download"></i>
                                </a>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-warning bookmark-btn"
                                data-id="<?= $doc['content_id'] ?>" data-type="document">
                                <?php if ($doc['is_bookmarked'] > 0): ?>
                                    <i class="fas fa-star text-success"></i>
                                <?php else: ?>
                                    <i class="far fa-star text-warning"></i>
                                <?php endif; ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state"><i class="fas fa-file-alt"></i>
                    <h4>No documents available</h4>
                </div>
            <?php endif; ?>
        </div>

        <!-- Podcasts -->
        <div class="tab-pane fade" id="podcasts">
            <?php if (count($podcasts) > 0): ?>
                <?php foreach ($podcasts as $podcast): 
                    $tags = fetchContentTags($pdo, $podcast['content_id'], 'podcast');
                ?>
                    <div class="podcast-card" data-content-id="<?= $podcast['content_id'] ?>">
                        <div class="podcast-image"><i class="fas fa-podcast"></i></div>
                        <div class="podcast-content">
                            <div class="podcast-title"><?= htmlspecialchars($podcast['title']) ?></div>
                            <div class="podcast-description"><?= htmlspecialchars($podcast['description']) ?></div>
                            
                            <!-- Rating Stars -->
                            <div class="rating-stars" data-content-id="<?= $podcast['content_id'] ?>" data-type="podcast">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star rating-star <?= $i <= $podcast['user_rating'] ? 'text-warning' : '' ?>"
                                       data-rating="<?= $i ?>"></i>
                                <?php endfor; ?>
                                <span class="rating-count">(<?= $podcast['rating_count'] ?>)</span>
                            </div>
                            
                            <!-- Tags -->
                            <?php if (!empty($tags)): ?>
                                <div class="tags mb-2">
                                    <?php foreach ($tags as $tag): ?>
                                        <span class="tag"><?= htmlspecialchars($tag['name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($podcast['file_path']): ?>
                                <audio controls style="width:100%; margin-top:0.5rem;">
                                    <source src="../Admin/<?= $podcast['file_path'] ?>" type="audio/mpeg">
                                </audio>
                            <?php elseif ($podcast['external_url']): ?>
                                <a href="<?= $podcast['external_url'] ?>" target="_blank" class="btn btn-primary btn-sm mt-1">Listen Online</a>
                            <?php endif; ?>

                            <button class="btn btn-sm btn-outline-warning bookmark-btn mt-2"
                                data-id="<?= $podcast['content_id'] ?>" data-type="podcast">
                                <?php if ($podcast['is_bookmarked'] > 0): ?>
                                    <i class="fas fa-star text-success"></i>
                                <?php else: ?>
                                    <i class="far fa-star text-warning"></i>
                                <?php endif; ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state"><i class="fas fa-podcast"></i>
                    <h4>No podcasts available</h4>
                </div>
            <?php endif; ?>
        </div>

        <!-- Success Stories -->
        <div class="tab-pane fade" id="stories">
            <?php if (count($stories) > 0): ?>
                <?php foreach ($stories as $story): 
                    $tags = fetchContentTags($pdo, $story['story_id'], 'story');
                ?>
                    <div class="story-card" data-story-id="<?= $story['story_id'] ?>">
                        <?php if (!empty($story['author_image'])): ?>
                            <div class="story-image">
                                <img src="../Admin/<?= htmlspecialchars($story['author_image']) ?>"
                                    alt="<?= htmlspecialchars($story['title']) ?>"
                                    style="width:120px; height:120px; object-fit:cover; border-radius:10px; margin-right:1rem;">
                            </div>
                        <?php endif; ?>
                        <div class="story-content">
                            <div class="story-title"><?= htmlspecialchars($story['title']) ?></div>
                            <div class="story-text"><?= nl2br(htmlspecialchars($story['content'])) ?></div>
                            
                            <!-- Rating Stars -->
                            <div class="rating-stars" data-content-id="<?= $story['story_id'] ?>" data-type="story">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star rating-star <?= $i <= $story['user_rating'] ? 'text-warning' : '' ?>"
                                       data-rating="<?= $i ?>"></i>
                                <?php endfor; ?>
                                <span class="rating-count">(<?= $story['rating_count'] ?>)</span>
                            </div>
                            
                            <!-- Tags -->
                            <?php if (!empty($tags)): ?>
                                <div class="tags mb-2">
                                    <?php foreach ($tags as $tag): ?>
                                        <span class="tag"><?= htmlspecialchars($tag['name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="story-author">
                                <i class="fas fa-user"></i> <?= htmlspecialchars($story['author_name'] ?: 'Anonymous') ?> |
                                <?= $story['target_audience'] ?>
                            </div>

                            <div class="d-flex justify-content-between align-items-end">
                                <p></p>
                                <button class="btn btn-sm btn-outline-warning bookmark-btn"
                                    data-id="<?= $story['story_id'] ?>" data-type="story">
                                    <?php if ($story['is_bookmarked'] > 0): ?>
                                        <i class="fas fa-star text-success"></i>
                                    <?php else: ?>
                                        <i class="far fa-star text-warning"></i>
                                    <?php endif; ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state"><i class="fas fa-book-open"></i>
                    <h4>No success stories available</h4>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'Footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.video-card, .podcast-card, .document-card').forEach(card => {
        card.addEventListener('click', function() {
            const contentId = this.getAttribute('data-content-id');
            if (!contentId) return;

            fetch('increment_view.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'type=content&id=' + contentId
            });
        });
    });

    document.querySelectorAll('.story-card').forEach(card => {
        card.addEventListener('click', function() {
            const storyId = this.getAttribute('data-story-id');
            if (!storyId) return;

            fetch('increment_view.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'type=story&id=' + storyId
            });
        });
    });

    document.querySelectorAll('.bookmark-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const contentId = this.dataset.id;
            const contentType = this.dataset.type;
            const icon = this.querySelector("i");

            fetch('bookmark.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'id=' + contentId + '&type=' + contentType
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'added') {
                        icon.classList.remove("far", "text-warning");
                        icon.classList.add("fas", "text-success");
                    } else if (data.status === 'removed') {
                        icon.classList.remove("fas", "text-success");
                        icon.classList.add("far", "text-warning");
                    }
                })
                .catch(err => console.error(err));
        });
    });

    document.querySelectorAll('.rating-star').forEach(star => {
        star.addEventListener('click', function(e) {
            e.stopPropagation();
            const rating = this.dataset.rating;
            const container = this.closest('.rating-stars');
            const contentId = container.dataset.contentId;
            const contentType = container.dataset.type;
            
            fetch('rate_content.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `id=${contentId}&type=${contentType}&rating=${rating}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update UI
                    const stars = container.querySelectorAll('.rating-star');
                    stars.forEach((s, index) => {
                        if (index < rating) {
                            s.classList.add('text-warning');
                        } else {
                            s.classList.remove('text-warning');
                        }
                    });
                    // Update count
                    const countSpan = container.querySelector('.rating-count');
                    countSpan.textContent = `(${data.new_count})`;
                }
            })
            .catch(error => console.error('Error:', error));
        });
    });
});

function togglePlaybackSpeed(videoId) {
    const video = document.getElementById(videoId);
    const speedButton = event.target;
    const speeds = [0.5, 0.75, 1, 1.25, 1.5, 2];
    const currentSpeed = video.playbackRate;
    const nextIndex = (speeds.indexOf(currentSpeed) + 1) % speeds.length;
    
    video.playbackRate = speeds[nextIndex];
    speedButton.textContent = `Speed: ${speeds[nextIndex]}x`;
}

function toggleTranscript(transcriptId) {
    const transcript = document.getElementById(transcriptId);
    transcript.style.display = transcript.style.display === 'none' ? 'block' : 'none';
}

function openRelatedContent(contentType, contentId) {
    alert(`Opening ${contentType} with ID: ${contentId}`);
}
</script>
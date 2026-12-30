<?php
require_once __DIR__ . "/includes/session.php";

$pageTitle = "Community | Witchy";
$pageCss = "community.css";

require_once __DIR__ . "/models/DBConnector.php";

$pdoConnector = new \DataAccess\DB\DBConnector();
$pdo = $pdoConnector->connectToDB();

// Retrieve three recent community posts.
$communityPosts = [];

$sql = "
    SELECT
        p.post_id,
        p.title,
        p.description,
        p.topic,
        p.created_at,
        u.username,

        (
            SELECT pm.file
            FROM post_media pm
            WHERE pm.post_id = p.post_id
            ORDER BY pm.sort_order ASC, pm.media_id ASC
            LIMIT 1
        ) AS media_file,

        (
            SELECT pm.media_type
            FROM post_media pm
            WHERE pm.post_id = p.post_id
            ORDER BY pm.sort_order ASC, pm.media_id ASC
            LIMIT 1
        ) AS media_type

    FROM post p

    INNER JOIN users u
        ON u.user_id = p.user_id

    ORDER BY p.created_at DESC, p.post_id DESC

    LIMIT 3
";

$stmt = $pdo->query($sql);
$communityPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Safely output HTML text.
function communityEscape($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

$isCommunityMember = isset($_SESSION["user_id"]);

require_once __DIR__ . "/includes/public-header.php";
?>

<!-- Reconstructed low-fidelity concept for UX comparison; not a historical test artifact. -->
<style>
    .community-prototype .prototype-shell {
        width: min(100% - 32px, 1020px);
        margin: 0 auto;
        padding: 28px 0 42px;
    }
    .community-prototype .prototype-status {
        display: block;
        margin: 0 0 20px;
        font-size: .85rem;
        color: var(--text-muted, inherit);
    }
    .community-prototype .prototype-hero {
        display: grid;
        grid-template-columns: 1.25fr 1fr;
        gap: 24px;
        align-items: start;
        margin-bottom: 32px;
    }
    .community-prototype .prototype-hero h1 {
        font-size: clamp(1.8rem, 3vw, 2.4rem);
        margin: 0 0 16px;
        line-height: 1.2;
    }
    .community-prototype .prototype-shell p {
        max-width: 70ch;
        margin: 0 0 16px;
        line-height: 1.6;
    }
    .community-prototype .prototype-image {
        min-height: 230px;
        border: 2px dashed var(--border, #888);
        background: var(--surface, transparent);
        display: grid;
        place-items: center;
        text-align: center;
        padding: 16px;
        box-sizing: border-box;
    }
    .community-prototype .prototype-section {
        border-top: 1px solid var(--border, #888);
        padding: 24px 0;
    }
    .community-prototype .prototype-section h2 {
        font-size: 1.35rem;
        margin: 0 0 12px;
    }
    .community-prototype .prototype-list {
        list-style: disc;
        padding-left: 1.5rem;
        margin: 12px 0;
        line-height: 1.8;
    }
    .community-prototype .community-posts {
        border-top: 1px solid var(--border, #888);
        padding: 24px 0;
    }
    .community-prototype .community-section-heading {
        text-align: left;
        margin: 0 0 20px;
        max-width: none;
    }
    .community-prototype .community-section-heading h2 {
        font-size: 1.35rem;
    }
    .community-prototype .prototype-utility {
        width: min(100% - 32px, 1020px);
        margin: 0 auto;
        padding: 24px 0 40px;
        border-top: 1px solid var(--border, #888);
    }
    @media (max-width: 700px) {
        .community-prototype .prototype-hero {
            grid-template-columns: 1fr;
        }
    }
</style>

<main class="community-page community-prototype">

    <div class="prototype-shell">
        <p class="prototype-status">Community · concept prototype</p>

        <section class="prototype-hero">
            <div>
                <h1>Community for witchcraft practitioners</h1>
                <p>
                    Witchy is a network for people interested in sharing their
                    knowledge of witchcraft. Members can publish information
                    about their practices, participate in discussions and
                    establish connections with other members.
                </p>
                <p>
                    Create an account to contribute content and participate
                    in community activities.
                </p>
                <?php if (!$isCommunityMember): ?>
                    <a href="register.php" class="button button-primary">Register</a>
                <?php else: ?>
                    <a href="feed.php" class="button button-primary">Go to feed</a>
                <?php endif; ?>
            </div>

            <div class="prototype-image">
                <span>Community image — planned</span>
            </div>
        </section>

        <section class="prototype-section">
            <h2>About</h2>
            <p>
                The community is intended for practitioners who want to share
                their experiences, demonstrate their knowledge and exchange
                information about spiritual practices. Members are encouraged
                to publish content and maintain an active presence.
            </p>
        </section>

        <section class="prototype-section">
            <h2>Community features</h2>
            <ul class="prototype-list">
                <li>Publish posts about your practice</li>
                <li>Comment on other members' posts</li>
                <li>Share your knowledge and experiences</li>
                <li>Connect with other practitioners</li>
            </ul>
        </section>
    </div>

    <!-- ========================================
         4. COMMUNITY POSTS
         ======================================== -->

    <section class="community-posts"
             id="community-posts">

        <div class="community-container">

            <div class="community-section-heading">

                <p class="community-eyebrow">
                    FROM THE COMMUNITY
                </p>

                <h2>Recent member activity</h2>

                <p>
                    A list of recent contributions published by registered members.
                </p>

            </div>


            <?php if (!empty($communityPosts)): ?>

                <div class="community-post-grid">

                    <?php foreach ($communityPosts as $post): ?>

                        <?php
                        $postUrl = "post.php?id="
                            . (int) $post["post_id"];

                        $mediaFile = trim(
                            (string) ($post["media_file"] ?? "")
                        );

                        $mediaType = strtolower(trim(
                            (string) ($post["media_type"] ?? "")
                        ));

                        $mediaPath = $mediaFile !== ""
                            ? "uploads/posts/"
                                . rawurlencode(basename($mediaFile))
                            : "";

                        $description = trim(
                            (string) ($post["description"] ?? "")
                        );

                        $previewText = $description !== ""
                            ? mb_strimwidth(
                                $description,
                                0,
                                200,
                                "..."
                            )
                            : "Discover this community post on Witchy.";
                        ?>

                        <article class="community-post-card">

                            <div class="community-post-media">

                                <?php if (
                                    $mediaType === "image" &&
                                    $mediaPath !== ""
                                ): ?>

                                    <a href="<?= communityEscape($postUrl) ?>">

                                        <img
                                            src="<?= communityEscape($mediaPath) ?>"
                                            alt="<?= communityEscape($post["title"]) ?>"
                                            loading="lazy"
                                        >

                                    </a>

                                <?php elseif (
                                    $mediaType === "video" &&
                                    $mediaPath !== ""
                                ): ?>

                                    <a
                                        href="<?= communityEscape($postUrl) ?>"
                                        class="community-video-preview"
                                    >
                                        <span aria-hidden="true">▶</span>
                                        <span>View video post</span>
                                    </a>

                                <?php else: ?>

                                    <a
                                        href="<?= communityEscape($postUrl) ?>"
                                        class="community-post-placeholder"
                                    >
                                        <span aria-hidden="true">✦</span>

                                        <p>
                                            <?= communityEscape($previewText) ?>
                                        </p>
                                    </a>

                                <?php endif; ?>

                            </div>


                            <div class="community-post-content">

                                <?php if (!empty($post["topic"])): ?>

                                    <span class="community-post-topic">
                                        <?= communityEscape($post["topic"]) ?>
                                    </span>

                                <?php endif; ?>


                                <h3>
                                    <a href="<?= communityEscape($postUrl) ?>">
                                        <?= communityEscape(
                                            $post["title"] ?: "Untitled post"
                                        ) ?>
                                    </a>
                                </h3>


                                <p class="community-post-author">
                                    @<?= communityEscape($post["username"]) ?>
                                </p>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>


                <div class="community-posts-footer">

                    <a
                        href="public-explore.php"
                        class="button button-secondary"
                    >
                        View posts
                    </a>

                </div>

            <?php else: ?>

                <div class="community-posts-empty">

                    <span aria-hidden="true">✦</span>

                    <h3>Our story is just beginning</h3>

                    <p>
                        Community posts will appear here
                        as members begin sharing.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <section class="prototype-utility">
        <h2>Membership</h2>
        <p>Register to start publishing content and participating in the community.</p>
        <?php if (!$isCommunityMember): ?>
            <a href="register.php" class="button button-primary">Register</a>
        <?php else: ?>
            <a href="feed.php" class="button button-primary">Go to feed</a>
        <?php endif; ?>
        <p><a href="public-rules.php">Community rules</a></p>
    </section>

</main>

<?php
require_once __DIR__ . "/includes/public-footer.php";
?>

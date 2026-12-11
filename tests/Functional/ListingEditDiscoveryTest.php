<?php

declare(strict_types=1);

namespace OmniBuy\Tests\Functional;

use OmniBuy\Tests\Support\HttpClient;
use PDO;
use PHPUnit\Framework\TestCase;

final class ListingEditDiscoveryTest extends TestCase
{
    private const PASSWORD = 'Sup3rSecret!';

    private HttpClient $browser;
    private PDO $pdo;
    private int $userId;
    private int $listingId;
    private int $categoryId;
    private int $parentCategoryId;
    private string $email;
    private string $username;
    private string $originalTitle;
    private string $updatedTitle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->browser = HttpClient::fromEnvironment();
        $this->pdo = new PDO(
            sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                getenv('DB_HOST') ?: 'db',
                (int) (getenv('DB_PORT') ?: 3306),
                getenv('DB_NAME') ?: 'omnibuy'
            ),
            getenv('DB_USER') ?: '',
            getenv('DB_PASSWORD') ?: '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        $suffix = bin2hex(random_bytes(6));
        $this->username = "scrum135_$suffix";
        $this->email = "scrum135_$suffix@example.test";
        $this->originalTitle = "SCRUM135 original $suffix";
        $this->updatedTitle = "SCRUM135 updated $suffix";

        $this->pdo->prepare('
            INSERT INTO users (
                first_name, last_name, username, email,
                password_hash, phone_number, birth_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ')->execute([
            'SCRUM135',
            'Fixture',
            $this->username,
            $this->email,
            password_hash(self::PASSWORD, PASSWORD_DEFAULT),
            '555-0135',
            '2000-01-01',
        ]);
        $this->userId = (int) $this->pdo->lastInsertId();

        $this->pdo->prepare('
            INSERT INTO seller_profiles (
                user_id, store_name, payout_account_reference
            ) VALUES (?, ?, ?)
        ')->execute([
            $this->userId,
            "SCRUM135 Store $suffix",
            "SCRUM135_$suffix",
        ]);

        $category = $this->pdo->query("
            SELECT category_id, parent_category_id
            FROM categories
            WHERE parent_category_id IS NOT NULL
            ORDER BY category_id
            LIMIT 1
        ")->fetch();
        self::assertIsArray($category, 'A seeded subcategory is required.');

        $this->categoryId = (int) $category['category_id'];
        $this->parentCategoryId = (int) $category['parent_category_id'];

        $this->pdo->prepare('
            INSERT INTO listings (
                seller_user_id, category_id, item_name, item_description,
                sale_type, fulfillment_type, price, `condition`,
                quantity, listing_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ')->execute([
            $this->userId,
            $this->categoryId,
            $this->originalTitle,
            'Original listing description.',
            'fixed_price',
            'shipping',
            '19.99',
            'good',
            1,
            'active',
        ]);
        $this->listingId = (int) $this->pdo->lastInsertId();

        $this->pdo->prepare('
            INSERT INTO listing_images (listing_id, image_url, display_order)
            VALUES (?, ?, ?)
        ')->execute([
            $this->listingId,
            '/assets/images/listing/listing-default-img.jpg',
            1,
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->pdo)) {
            if (isset($this->listingId)) {
                foreach (['listing_views', 'listing_price_history', 'listing_images'] as $table) {
                    $this->pdo->prepare(
                        "DELETE FROM $table WHERE listing_id = ?"
                    )->execute([$this->listingId]);
                }

                $this->pdo->prepare(
                    'DELETE FROM listings WHERE listing_id = ?'
                )->execute([$this->listingId]);
            }

            if (isset($this->userId)) {
                $this->pdo->prepare(
                    'DELETE FROM search_history WHERE user_id = ?'
                )->execute([$this->userId]);
                $this->pdo->prepare(
                    'DELETE FROM listing_views WHERE user_id = ?'
                )->execute([$this->userId]);
                $this->pdo->prepare(
                    'DELETE FROM seller_profiles WHERE user_id = ?'
                )->execute([$this->userId]);
                $this->pdo->prepare(
                    'DELETE FROM users WHERE user_id = ?'
                )->execute([$this->userId]);
            }
        }

        parent::tearDown();
    }

    public function testUpdatedListingAppearsInMarketplaceDiscovery(): void
    {
        $this->logIn();

        $before = $this->search($this->originalTitle);
        self::assertSame(200, $before['status']);
        self::assertStringContainsString($this->originalTitle, $before['body']);

        $edit = $this->browser->get(
            '/pages/edit-listing.php?id=' . $this->listingId
        );
        self::assertSame(303, $edit['status']);
        self::assertSame('/pages/create-listing.php', $edit['location']);

        $listingForm = $this->browser->get('/pages/create-listing.php');
        self::assertSame(200, $listingForm['status']);
        self::assertStringContainsString('Edit Listing', $listingForm['body']);

        $stepOne = $this->browser->post('/pages/create-listing.php', [
            'title' => $this->updatedTitle,
            'price' => '42.50',
            'description' => 'Updated description for Discovery integration.',
        ]);
        self::assertSame(303, $stepOne['status']);
        self::assertSame('create-listing-details.php', $stepOne['location']);

        $detailsForm = $this->browser->get('/pages/create-listing-details.php');
        self::assertSame(200, $detailsForm['status']);

        $save = $this->browser->post('/pages/create-listing-details.php', [
            'csrf_token' => HttpClient::csrfToken($detailsForm['body']),
            'main_category' => (string) $this->parentCategoryId,
            'category' => (string) $this->categoryId,
            'condition' => 'good',
            'quantity' => '1',
            'fulfillment_type' => 'shipping',
        ]);
        self::assertSame(303, $save['status']);
        self::assertSame('my-listings.php?edited=1', $save['location']);

        $storedListing = $this->pdo->prepare('
            SELECT seller_user_id, category_id, item_name, price, listing_status
            FROM listings
            WHERE listing_id = ?
        ');
        $storedListing->execute([$this->listingId]);
        $stored = $storedListing->fetch();
        self::assertIsArray($stored);
        self::assertSame($this->userId, (int) $stored['seller_user_id']);
        self::assertSame($this->categoryId, (int) $stored['category_id']);
        self::assertSame($this->updatedTitle, $stored['item_name']);
        self::assertSame('42.50', $stored['price']);
        self::assertSame('active', $stored['listing_status']);

        $imageCount = $this->pdo->prepare('
            SELECT COUNT(*)
            FROM listing_images
            WHERE listing_id = ?
              AND image_url = ?
        ');
        $imageCount->execute([
            $this->listingId,
            '/assets/images/listing/listing-default-img.jpg',
        ]);
        self::assertSame(1, (int) $imageCount->fetchColumn());

        $after = $this->search($this->updatedTitle);
        self::assertSame(200, $after['status']);
        self::assertStringContainsString($this->updatedTitle, $after['body']);
        self::assertStringContainsString(
            'href="/pages/listing.php?id=' . $this->listingId . '"',
            $after['body']
        );
        self::assertStringNotContainsString($this->originalTitle, $after['body']);

        $detail = $this->browser->get(
            '/pages/listing.php?id=' . $this->listingId
        );
        self::assertSame(200, $detail['status']);
        self::assertStringContainsString($this->updatedTitle, $detail['body']);
        self::assertStringContainsString('$42.50', $detail['body']);
        self::assertStringContainsString(
            'Updated description for Discovery integration.',
            $detail['body']
        );

        $oldSearch = $this->search($this->originalTitle);
        self::assertSame(200, $oldSearch['status']);
        self::assertStringNotContainsString(
            'href="/pages/listing.php?id=' . $this->listingId . '"',
            $oldSearch['body']
        );
        self::assertMatchesRegularExpression(
            '/class="search-results__count"[^>]*>\s*0\s+results?\b/',
            $oldSearch['body']
        );
    }

    private function logIn(): void
    {
        $loginPage = $this->browser->get('/pages/login.php');
        self::assertSame(200, $loginPage['status']);

        $response = $this->browser->post('/pages/login.php', [
            'identifier' => $this->email,
            'password' => self::PASSWORD,
            'csrf_token' => HttpClient::csrfToken($loginPage['body']),
            'redirect' => '/',
        ]);

        self::assertSame(302, $response['status']);
    }

    /** @return array{status: int, location: ?string, body: string} */
    private function search(string $query): array
    {
        return $this->browser->get('/pages/search.php?' . http_build_query([
            'q' => $query,
            'search_type' => 'items',
        ]));
    }
}

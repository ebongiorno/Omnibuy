# SCRUM-135: Marketplace Discovery Integration Evidence

**Scope:** Sprint 5 cross-team integration testing at the Marketplace Discovery boundary

**Issue:** [SCRUM-135](https://cpsc491capstonegroup2.atlassian.net/browse/SCRUM-135)

**Evidence status:** Automated coverage is present; execution of the complete suite is pending in a configured Docker environment.

## Evidence map

| Completion criterion | Project evidence | Status in this evidence package |
|---|---|---|
| Newly created active listing appears in Discovery | [`CreateListingFlowTest.php`](../../tests/Functional/CreateListingFlowTest.php) checks that the new listing is returned by item search and links to its detail page. | Test added; execution pending |
| Edited listing changes appear in Discovery | [`ListingEditDiscoveryTest.php`](../../tests/Functional/ListingEditDiscoveryTest.php) edits a listing through the seller workflow, then checks the updated search result, detail title, price, and description; the old search no longer returns it. | Test added; execution pending |
| Hidden listing disappears from public Discovery | [`PauseResumeListingTest.php`](../../tests/Functional/PauseResumeListingTest.php) checks search and detail-page visibility after pausing. | Existing test; execution not verified here |
| Sold listing is excluded where required | [`MarkListingSoldTest.php`](../../tests/Functional/MarkListingSoldTest.php) checks Browse All and keyword search before and after marking sold. | Existing test; execution not verified here |
| Seller/public profile data displays correctly | [`ListingDetailTest.php`](../../tests/Functional/ListingDetailTest.php), [`SellerSearchTest.php`](../../tests/Functional/SellerSearchTest.php), and [`ProfileTest.php`](../../tests/Integration/ProfileTest.php) cover public seller data and profile listing visibility. | Existing tests; execution not verified here |
| Shipping and meetup listings follow Discovery behavior | [`SearchPageTest.php`](../../tests/Functional/SearchPageTest.php) and [`ListingDetailTest.php`](../../tests/Functional/ListingDetailTest.php) cover fulfillment filtering and detail presentation. | Existing tests; execution not verified here |
| Shared database relationships remain valid | [`ListingCrudTest.php`](../../tests/Integration/ListingCrudTest.php), [`ProfileTest.php`](../../tests/Integration/ProfileTest.php), and the edit-flow test cover listing ownership, seller profile, category, image, and listing relationships through database-backed requests. | Existing/new tests; execution not verified here |
| Integration defects are recorded and assigned | No integration defect was confirmed during this static review. Do not record a pass or create a defect without executing the checks and observing a failure. | Pending test execution |
| Discovery regression suite passes after fixes | The CI workflow runs the PHPUnit suite, but no run result is captured by this evidence package. | Pending CI run |

## Reproduction

Run the app and database using the project Docker Compose setup, then execute:

```bash
docker compose exec -T web vendor/bin/phpunit --testdox tests/Functional/CreateListingFlowTest.php tests/Functional/ListingEditDiscoveryTest.php tests/Functional/PauseResumeListingTest.php tests/Functional/MarkListingSoldTest.php tests/Functional/ListingDetailTest.php tests/Functional/SellerSearchTest.php tests/Functional/SearchPageTest.php tests/Integration/ListingCrudTest.php tests/Integration/ProfileTest.php
```

Attach the resulting PHPUnit output and the CI run URL to SCRUM-135 after the tests have been executed. Record any observed integration defects with the failing case, actual/expected behavior, and the responsible feature owner.

## Execution record

- **Code review:** Implemented test coverage reviewed against the SCRUM-135 checklist.
- **Local PHPUnit run:** Not run. PHP, Composer, Docker, and `vendor/autoload.php` are unavailable in the current workspace.
- **CI result:** Not captured.
- **Overall:** Not yet verified complete. This report records test coverage and the exact outstanding verification steps; it does not claim unexecuted tests passed.

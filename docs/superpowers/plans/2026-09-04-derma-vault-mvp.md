# Derma Vault MVP Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 승인된 피부과 의료진이 보호된 자료와 영상을 열람하고 비개발자 관리자가 전체 콘텐츠를 운영할 수 있는 배포 가능한 회원제 WordPress MVP를 구축한다.

**Architecture:** Docker Compose에서 WordPress/PHP를 운영하고 `.env`의 공용 MariaDB를 사용하며, 맞춤 테마가 회원 UI를 담당한다. 프로젝트 전용 플러그인이 회원 상태, 콘텐츠 모델, MinIO 비공개 객체, Vimeo 임베드, 감사 로그를 소유하며 모든 보호 요청에서 서버 권한을 재검사한다.

**Tech Stack:** WordPress, PHP 8.3, MariaDB 11.4, AWS SDK for PHP(S3 호환 MinIO), Docker Compose, PHPUnit, WordPress Coding Standards, Playwright

**Spec:** `docs/superpowers/specs/2026-09-04-derma-vault-mvp-design.md`

## Global Constraints

- 보호 자료와 가입 증빙은 기존 S3 호환 MinIO의 비공개 객체로 저장한다.
- 영상은 Vimeo 비공개 임베드와 허용 도메인 제한을 사용한다.
- 회원 상태는 `pending`, `approved`, `rejected`, `suspended` 네 값만 사용한다.
- 승인 회원만 영상 및 보호 자료 원본에 접근할 수 있다.
- 보호 자료 서명 URL 기본 만료 시간은 120초다.
- 비밀번호, 식별 번호 원문, MinIO 비밀키, 전체 서명 URL을 로그에 남기지 않는다.
- `.env` 실제 값은 커밋하지 않고 `.env.example`에는 키 이름과 안전한 예시만 둔다.
- 범용 페이지 빌더를 사용하지 않고 맞춤 테마와 전용 플러그인으로 구현한다.

---

### Task 1: 실행 가능한 WordPress 개발 환경

**Files:**
- Create: `.gitignore`
- Create: `.env.example`
- Create: `compose.yaml`
- Create: `composer.json`
- Create: `phpunit.xml.dist`
- Create: `tests/bootstrap.php`
- Create: `tests/Smoke/EnvironmentTest.php`

**Interfaces:**
- Consumes: 기존 `.env`의 `S3_*` 및 `AWS_*` 값
- Produces: 공용 MariaDB에 연결하는 `docker compose up -d`, Composer autoload, `composer test`, `composer lint`

- [ ] **Step 1: 환경 계약 테스트를 작성한다**

```php
final class EnvironmentTest extends PHPUnit\Framework\TestCase {
    public function test_required_storage_variables_are_declared(): void {
        $example = file_get_contents(dirname(__DIR__, 2).'/.env.example');
        foreach (['S3_ENDPOINT','S3_BUCKET','S3_ACCESS_KEY_ID','S3_SECRET_ACCESS_KEY','S3_REGION'] as $key) {
            self::assertStringContainsString($key.'=', $example);
        }
    }
}
```

- [ ] **Step 2: 테스트가 실패하는지 확인한다**

Run: `composer install && vendor/bin/phpunit tests/Smoke/EnvironmentTest.php`
Expected: FAIL because `.env.example` does not exist.

- [ ] **Step 3: Compose와 도구 설정을 구현한다**

`compose.yaml`에 `wordpress`, `wp-cli` 서비스를 정의하고 두 서비스가 `.env`의 공용 MariaDB `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`를 사용하게 한다. 로컬 DB 컨테이너와 DB volume은 만들지 않는다. `.env.example`에는 `WP_*`, `DB_*`, `S3_*`, `VIMEO_ALLOWED_DOMAIN`, `DERMA_EVIDENCE_RETENTION_DAYS=30`, `DERMA_SIGNED_URL_TTL=120`을 선언한다. Composer scripts는 아래 계약을 사용한다.

```json
{
  "scripts": {
    "test": "phpunit",
    "lint": "phpcs --standard=phpcs.xml.dist wp-content"
  }
}
```

- [ ] **Step 4: 환경과 정적 검사를 확인한다**

Run: `docker compose config && composer test && composer lint`
Expected: Compose config valid; tests PASS; lint PASS.

- [ ] **Step 5: 커밋한다**

```bash
git add .gitignore .env.example compose.yaml composer.json phpunit.xml.dist tests
git commit -m "build: scaffold WordPress development environment"
```

### Task 2: 전용 플러그인 기반과 회원 상태 모델

**Files:**
- Create: `wp-content/plugins/derma-vault/derma-vault.php`
- Create: `wp-content/plugins/derma-vault/src/Plugin.php`
- Create: `wp-content/plugins/derma-vault/src/Membership/Status.php`
- Create: `wp-content/plugins/derma-vault/src/Membership/AccessPolicy.php`
- Create: `tests/Unit/Membership/AccessPolicyTest.php`

**Interfaces:**
- Consumes: WordPress user ID and user meta key `derma_membership_status`
- Produces: `Status` enum; `AccessPolicy::canViewProtectedContent(int $userId): bool`

- [ ] **Step 1: 승인 회원만 허용하는 실패 테스트를 작성한다**

```php
public function test_only_approved_member_can_view_protected_content(): void {
    $statuses = [Status::Pending=>false, Status::Approved=>true, Status::Rejected=>false, Status::Suspended=>false];
    foreach ($statuses as $status => $expected) {
        $policy = new AccessPolicy(fn (int $id): string => $status->value);
        self::assertSame($expected, $policy->canViewProtectedContent(7));
    }
}
```

- [ ] **Step 2: 테스트 실패를 확인한다**

Run: `vendor/bin/phpunit tests/Unit/Membership/AccessPolicyTest.php`
Expected: FAIL because `Status` and `AccessPolicy` are missing.

- [ ] **Step 3: enum과 정책을 구현한다**

```php
enum Status: string { case Pending='pending'; case Approved='approved'; case Rejected='rejected'; case Suspended='suspended'; }
final class AccessPolicy {
    public function __construct(private readonly Closure $statusForUser) {}
    public function canViewProtectedContent(int $userId): bool {
        return ($this->statusForUser)($userId) === Status::Approved->value;
    }
}
```

플러그인 bootstrap은 PSR-4 autoload 후 `Plugin::boot()`를 호출하고 직접 파일 접근을 차단한다.

- [ ] **Step 4: 단위 테스트와 lint를 실행한다**

Run: `composer test -- tests/Unit/Membership && composer lint`
Expected: PASS.

- [ ] **Step 5: 커밋한다**

```bash
git add wp-content/plugins/derma-vault tests/Unit/Membership
git commit -m "feat: add membership status access policy"
```

### Task 3: 가입 신청과 관리자 승인

**Files:**
- Create: `wp-content/plugins/derma-vault/src/Membership/RegistrationService.php`
- Create: `wp-content/plugins/derma-vault/src/Membership/AdminMemberPage.php`
- Create: `wp-content/plugins/derma-vault/src/Security/IdentifierCipher.php`
- Create: `wp-content/plugins/derma-vault/src/Audit/AuditLogger.php`
- Create: `wp-content/plugins/derma-vault/src/Database/Migrations.php`
- Create: `tests/Unit/Membership/RegistrationServiceTest.php`
- Create: `tests/Integration/MembershipApprovalTest.php`

**Interfaces:**
- Consumes: `{name,hospital,email,phone,identifier_type,identifier,evidence_object_key,privacy_consent}`
- Produces: `RegistrationService::register(array $input): int`; `approve(int $userId, int $adminId): void`; `reject(int $userId, int $adminId, string $reason): void`

- [ ] **Step 1: 기본 상태와 암호화 저장 테스트를 작성한다**

```php
public function test_registration_is_pending_and_identifier_is_not_plaintext(): void {
    $id = $this->service->register($this->validInput(['identifier' => 'MED-12345']));
    self::assertSame('pending', get_user_meta($id, 'derma_membership_status', true));
    self::assertNotSame('MED-12345', get_user_meta($id, 'derma_identifier_ciphertext', true));
}
```

- [ ] **Step 2: 테스트 실패를 확인한다**

Run: `vendor/bin/phpunit tests/Unit/Membership/RegistrationServiceTest.php tests/Integration/MembershipApprovalTest.php`
Expected: FAIL because registration services are missing.

- [ ] **Step 3: 가입·승인·거절과 감사 로그를 구현한다**

WordPress REST route `POST /derma-vault/v1/register`에 nonce, 이메일, 전화번호, 식별 유형, 필수 동의 검증을 적용한다. `IdentifierCipher`는 `sodium_crypto_secretbox()`와 WordPress salt에서 파생한 키를 사용한다. `Migrations`는 `dbDelta()`로 감사 로그 테이블을 만들고 스키마 버전을 option에 기록한다. 승인/거절은 `manage_options` capability와 nonce를 모두 확인하고 상태 변경 전후, 관리자 ID, 시각을 감사 로그에 저장한다.

- [ ] **Step 4: 전체 회원 테스트를 실행한다**

Run: `composer test -- tests/Unit/Membership tests/Integration/MembershipApprovalTest.php`
Expected: pending default, approval, rejection reason, unauthorized admin request all PASS.

- [ ] **Step 5: 커밋한다**

```bash
git add wp-content/plugins/derma-vault/src/Membership wp-content/plugins/derma-vault/src/Security wp-content/plugins/derma-vault/src/Audit wp-content/plugins/derma-vault/src/Database tests
git commit -m "feat: add clinician registration approval workflow"
```

### Task 4: MinIO 비공개 자료와 증빙 처리

**Files:**
- Create: `wp-content/plugins/derma-vault/src/Storage/ObjectStorage.php`
- Create: `wp-content/plugins/derma-vault/src/Storage/S3ObjectStorage.php`
- Create: `wp-content/plugins/derma-vault/src/Storage/ProtectedDownloadController.php`
- Create: `wp-content/plugins/derma-vault/src/Storage/EvidenceRetention.php`
- Create: `tests/Unit/Storage/ProtectedDownloadControllerTest.php`
- Create: `tests/Integration/MinioStorageTest.php`

**Interfaces:**
- Produces: `ObjectStorage::putPrivate(string $key, StreamInterface $body, string $contentType): void`; `temporaryUrl(string $key, int $ttlSeconds): UriInterface`; `delete(string $key): void`
- Produces: REST `GET /derma-vault/v1/materials/{id}/view`

- [ ] **Step 1: 거부와 120초 URL 테스트를 작성한다**

```php
public function test_denies_unapproved_user_without_signing(): void {
    $response = $this->controller->view(15, 9);
    self::assertSame(403, $response->get_status());
    self::assertSame(0, $this->storage->temporaryUrlCalls);
}
public function test_approved_user_receives_short_lived_url(): void {
    $response = $this->approvedController()->view(15, 9);
    self::assertSame(120, $this->storage->lastTtl);
}
```

- [ ] **Step 2: 테스트 실패를 확인한다**

Run: `vendor/bin/phpunit tests/Unit/Storage/ProtectedDownloadControllerTest.php`
Expected: FAIL because storage interfaces are missing.

- [ ] **Step 3: S3 호환 어댑터와 보호 컨트롤러를 구현한다**

AWS SDK client에 endpoint, region, credentials, `use_path_style_endpoint`를 환경변수로 전달한다. 객체 키는 `materials/{uuid}`와 `evidence/{uuid}`로 생성한다. 컨트롤러는 로그인, 승인 상태, 게시 기간, 자료 정책을 검사하고 감사 로그를 남긴 뒤에만 URL을 발급한다. 만료 증빙 삭제 작업은 WP-Cron에 매일 등록한다.

- [ ] **Step 4: 단위 테스트와 실제 MinIO 통합 테스트를 실행한다**

Run: `composer test -- tests/Unit/Storage && RUN_MINIO_TESTS=1 vendor/bin/phpunit tests/Integration/MinioStorageTest.php`
Expected: access tests PASS; put/sign/delete round trip PASS.

- [ ] **Step 5: 커밋한다**

```bash
git add wp-content/plugins/derma-vault/src/Storage tests/Unit/Storage tests/Integration/MinioStorageTest.php
git commit -m "feat: protect MinIO materials with signed URLs"
```

### Task 5: 콘텐츠 모델과 관리자 CMS

**Files:**
- Create: `wp-content/plugins/derma-vault/src/Content/ContentTypes.php`
- Create: `wp-content/plugins/derma-vault/src/Content/PublicationPolicy.php`
- Create: `wp-content/plugins/derma-vault/src/Content/AdminFields.php`
- Create: `wp-content/plugins/derma-vault/src/Content/MaterialUpload.php`
- Create: `wp-content/plugins/derma-vault/src/Search/RelevanssiIntegration.php`
- Create: `tests/Unit/Content/PublicationPolicyTest.php`
- Create: `tests/Integration/ContentAdminTest.php`

**Interfaces:**
- Produces post types `dv_video`, `dv_material`, `dv_seminar`, `dv_notice` and Relevanssi search integration for member-visible content
- Produces taxonomies `dv_video_category`, `dv_material_product`, `dv_material_type`
- Produces `PublicationPolicy::isVisible(DateTimeImmutable $now, ?DateTimeImmutable $from, ?DateTimeImmutable $until): bool`

- [ ] **Step 1: 게시 기간 경계 테스트를 작성한다**

```php
#[DataProvider('visibilityCases')]
public function test_visibility(string $now, ?string $from, ?string $until, bool $expected): void {
    self::assertSame($expected, $this->policy->isVisible($this->date($now), $this->dateOrNull($from), $this->dateOrNull($until)));
}
```

데이터 제공자는 시작 전 `false`, 시작 시각 `true`, 종료 시각 `false`, 무기한 `true`를 포함한다.

- [ ] **Step 2: 테스트 실패를 확인한다**

Run: `vendor/bin/phpunit tests/Unit/Content/PublicationPolicyTest.php`
Expected: FAIL because policy is missing.

- [ ] **Step 3: 콘텐츠 타입과 안전한 관리자 필드를 구현한다**

영상에는 Vimeo ID, 발표자, 재생시간, 게시 기간을 둔다. 자료에는 MinIO object key, MIME type, 게시 기간, `download_allowed`를 둔다. 세미나에는 시작/종료, 장소, 외부 HTTPS 등록 URL을 둔다. 공지에는 중요 고정 여부를 둔다. Relevanssi는 영상·자료·공지의 제목, 본문, 발표자·제품·유형 메타데이터를 색인하고 승인 상태 및 게시 기간 밖의 보호 콘텐츠를 결과에서 제외한다. 모든 저장 handler는 capability, nonce, sanitize, URL scheme을 검증하고 자료 삭제는 WordPress 휴지통과 MinIO 영구 삭제를 분리한다.

- [ ] **Step 4: 콘텐츠 및 관리자 권한 테스트를 실행한다**

Run: `composer test -- tests/Unit/Content tests/Integration/ContentAdminTest.php`
Expected: CRUD, invalid URL rejection, unauthorized save rejection, publication boundaries PASS.

- [ ] **Step 5: 커밋한다**

```bash
git add wp-content/plugins/derma-vault/src/Content tests/Unit/Content tests/Integration/ContentAdminTest.php
git commit -m "feat: add protected content administration"
```

### Task 6: 맞춤 테마와 회원용 화면

**Files:**
- Create: `PRODUCT.md`
- Create: `DESIGN.md`
- Create: `wp-content/themes/derma-vault/style.css`
- Create: `wp-content/themes/derma-vault/functions.php`
- Create: `wp-content/themes/derma-vault/assets/css/tokens.css`
- Create: `wp-content/themes/derma-vault/assets/css/app.css`
- Create: `wp-content/themes/derma-vault/assets/js/app.js`
- Create: `wp-content/themes/derma-vault/parts/header.php`
- Create: `wp-content/themes/derma-vault/parts/content-card.php`
- Create: `wp-content/themes/derma-vault/front-page.php`
- Create: `wp-content/themes/derma-vault/archive-dv_video.php`
- Create: `wp-content/themes/derma-vault/single-dv_video.php`
- Create: `wp-content/themes/derma-vault/archive-dv_material.php`
- Create: `wp-content/themes/derma-vault/single-dv_material.php`
- Create: `wp-content/themes/derma-vault/archive-dv_seminar.php`
- Create: `wp-content/themes/derma-vault/archive-dv_notice.php`
- Create: `wp-content/themes/derma-vault/page-auth.php`
- Create: `tests/E2E/member-journey.spec.ts`
- Create: `tests/E2E/visual.spec.ts`

**Interfaces:**
- Consumes: WordPress post types, taxonomies and protected material REST endpoint
- Produces: responsive member routes and reusable PHP template parts

- [ ] **Step 1: 접근성과 핵심 탐색 E2E 테스트를 작성한다**

```ts
test('approved clinician finds and opens a webinar', async ({ page }) => {
  await loginAsApprovedMember(page);
  await page.goto('/videos/');
  await page.getByRole('textbox', { name: '영상 검색' }).fill('리프팅');
  await page.getByRole('link', { name: /리프팅 임상 웨비나/ }).click();
  await expect(page.getByTitle('Vimeo 영상 플레이어')).toBeVisible();
});
```

- [ ] **Step 2: E2E 테스트 실패를 확인한다**

Run: `npx playwright test tests/E2E/member-journey.spec.ts`
Expected: FAIL because theme routes and controls are missing.

- [ ] **Step 3: 디자인 문맥을 확정하고 테마를 구현한다**

구현 직전에 `impeccable`의 context, new-work, craft-floor 지침을 순서대로 적용해 `PRODUCT.md`, `DESIGN.md`와 토큰을 확정한다. 아이보리/차콜/청록 색상, 한글 중심 타이포그래피, 44px 이상 터치 타깃, 명확한 포커스, 일관된 카드와 빈 상태를 구현한다. 모든 목록은 서버 페이지네이션과 검색/필터를 제공하고, Vimeo iframe에는 title과 제한된 allow 속성을 둔다.

- [ ] **Step 4: 데스크톱과 모바일을 한 번에 시각 검수한다**

Run: `npx playwright test tests/E2E/member-journey.spec.ts && npx playwright test tests/E2E/visual.spec.ts`
Expected: journeys PASS; 1440×900 and 390×844 screenshots have no overflow, overlap, missing focus or contrast defect.

- [ ] **Step 5: 커밋한다**

```bash
git add PRODUCT.md DESIGN.md wp-content/themes/derma-vault tests/E2E
git commit -m "feat: build premium clinician content experience"
```

### Task 7: 워터마크 자료 뷰어와 세미나 연결

**Files:**
- Create: `wp-content/themes/derma-vault/assets/js/material-viewer.js`
- Create: `wp-content/themes/derma-vault/parts/material-viewer.php`
- Create: `wp-content/plugins/derma-vault/src/Content/WatermarkPayload.php`
- Create: `tests/Unit/Content/WatermarkPayloadTest.php`
- Create: `tests/E2E/protected-material.spec.ts`

**Interfaces:**
- Consumes: protected view endpoint response `{url,mimeType,expiresAt,downloadAllowed,watermark}`
- Produces: `WatermarkPayload::forUser(int $userId, DateTimeImmutable $viewedAt): array{name:string,hospital:string,viewedAt:string}`

- [ ] **Step 1: 워터마크와 다운로드 정책 테스트를 작성한다**

```ts
test('viewer overlays identity and hides download action', async ({ page }) => {
  await loginAsApprovedMember(page);
  await page.goto('/materials/sample-material/');
  await expect(page.getByText(/홍길동 · 더마의원/)).toBeVisible();
  await expect(page.getByRole('link', { name: '다운로드' })).toHaveCount(0);
});
```

- [ ] **Step 2: 테스트 실패를 확인한다**

Run: `npx playwright test tests/E2E/protected-material.spec.ts`
Expected: FAIL because viewer is missing.

- [ ] **Step 3: 뷰어와 외부 세미나 링크 안전장치를 구현한다**

PDF/image viewer는 REST 응답을 받은 뒤 워터마크 레이어를 반복 렌더링하고 URL 만료 시 새 권한 요청을 수행한다. `downloadAllowed=false`이면 다운로드 UI와 브라우저 기본 PDF 도구를 숨긴다. 외부 등록 링크는 HTTPS만 허용하고 새 창에 `noopener noreferrer`를 적용하며 외부 이동임을 레이블로 알린다.

- [ ] **Step 4: 권한별 E2E 테스트를 실행한다**

Run: `composer test -- tests/Unit/Content/WatermarkPayloadTest.php && npx playwright test tests/E2E/protected-material.spec.ts`
Expected: approved view PASS; pending/suspended direct request returns 403; watermark and link safety PASS.

- [ ] **Step 5: 커밋한다**

```bash
git add wp-content/themes/derma-vault wp-content/plugins/derma-vault/src/Content tests
git commit -m "feat: add watermarked protected material viewer"
```

### Task 8: 보안 강화, 감사 로그와 백업

**Files:**
- Create: `wp-content/plugins/derma-vault/src/Security/LoginRateLimiter.php`
- Create: `wp-content/plugins/derma-vault/src/Audit/AdminAuditPage.php`
- Create: `bin/backup.sh`
- Create: `bin/restore.sh`
- Create: `tests/Unit/Security/LoginRateLimiterTest.php`
- Create: `tests/Integration/AuditLogTest.php`
- Create: `tests/smoke.sh`

**Interfaces:**
- Produces: `LoginRateLimiter::attempt(string $key, DateTimeImmutable $now): AttemptResult`
- Produces: encrypted DB dump and MinIO versioned backup manifest

- [ ] **Step 1: 로그인 제한과 비밀정보 제거 테스트를 작성한다**

```php
public function test_sixth_failed_attempt_is_blocked_for_fifteen_minutes(): void {
    for ($i = 0; $i < 5; $i++) { self::assertTrue($this->limiter->attempt('ip:user', $this->now)->allowed); }
    self::assertFalse($this->limiter->attempt('ip:user', $this->now)->allowed);
}
public function test_audit_context_redacts_signed_query(): void {
    self::assertStringNotContainsString('X-Amz-Signature', $this->logger->sanitize($this->signedUrl));
}
```

- [ ] **Step 2: 테스트 실패를 확인한다**

Run: `composer test -- tests/Unit/Security tests/Integration/AuditLogTest.php`
Expected: FAIL because limiter and sanitizer are missing.

- [ ] **Step 3: 보안 제어와 복구 가능한 백업을 구현한다**

계정+IP 복합 키로 15분 동안 5회 실패를 허용한다. 감사 테이블에는 actor, action, object type/id, result, IP hash, user agent, timestamp만 저장한다. 백업 스크립트는 `mariadb-dump --single-transaction` 결과를 암호화하고 MinIO 객체 목록·version ID manifest를 생성한다. 복구 스크립트는 대상 DB명과 확인 플래그를 요구하고 복원 후 smoke test를 실행한다.

- [ ] **Step 4: 보안 및 백업 smoke test를 실행한다**

Run: `composer test && bash tests/smoke.sh`
Expected: all tests PASS; smoke verifies health, unauthorized 403, approved 200, backup artifact and manifest existence.

- [ ] **Step 5: 커밋한다**

```bash
git add wp-content/plugins/derma-vault/src/Security wp-content/plugins/derma-vault/src/Audit bin tests
git commit -m "feat: harden authentication audit and recovery"
```

### Task 9: 납품 문서와 최종 검증

**Files:**
- Create: `docs/requirements.md`
- Create: `docs/screen-map.md`
- Create: `docs/database-schema.md`
- Create: `docs/deployment.md`
- Create: `docs/operations.md`
- Create: `docs/backup-restore.md`
- Create: `README.md`
- Modify: `tests/smoke.sh`

**Interfaces:**
- Consumes: Tasks 1–8의 실제 명령, 환경변수, 데이터 구조와 운영 화면
- Produces: 비개발자 운영자와 배포 담당자가 재현할 수 있는 납품 문서

- [ ] **Step 1: 문서 검증 smoke assertion을 작성한다**

```bash
for file in README.md docs/requirements.md docs/screen-map.md docs/database-schema.md docs/deployment.md docs/operations.md docs/backup-restore.md; do
  test -s "$file" || { echo "missing document: $file"; exit 1; }
done
```

- [ ] **Step 2: 검증 실패를 확인한다**

Run: `bash tests/smoke.sh`
Expected: FAIL and name the first missing document.

- [ ] **Step 3: 실제 운영 절차를 문서화한다**

README에는 15분 내 로컬 실행 절차를, deployment에는 TLS·도메인·Vimeo 허용 도메인·cron 설정을, operations에는 회원 승인과 콘텐츠 게시 절차를 기록한다. database-schema에는 WordPress 기본 테이블과 전용 user meta/post meta/audit table을 구분한다. 모든 명령은 복사 실행 가능하게 작성하고 실제 비밀값은 포함하지 않는다.

- [ ] **Step 4: 최종 게이트를 실행한다**

Run: `docker compose config && composer lint && composer test && npx playwright test && bash tests/smoke.sh && git diff --check`
Expected: every command exits 0; no PHP lint errors, test failures, responsive regressions, smoke failures or whitespace errors.

- [ ] **Step 5: 최종 커밋을 만든다**

```bash
git add README.md docs tests/smoke.sh
git commit -m "docs: add deployment and operations handoff"
```

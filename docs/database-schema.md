# 데이터베이스 스키마

이 시스템은 WordPress의 단일 MariaDB 데이터베이스를 사용한다. 실제 접두사는 `WP_TABLE_PREFIX`/`WORDPRESS_TABLE_PREFIX`이며 기본값은 `dv_`이다. 아래의 `dv_`는 예시일 뿐, 운영 환경에서 접두사를 하드코딩하지 않는다.

## WordPress 기본 테이블

WordPress 7.1 설치는 일반적으로 다음 테이블을 만든다: `dv_posts`, `dv_postmeta`, `dv_users`, `dv_usermeta`, `dv_terms`, `dv_term_taxonomy`, `dv_term_relationships`, `dv_termmeta`, `dv_options`, `dv_comments`, `dv_commentmeta`, `dv_links`.

회원 계정은 `dv_users`에, 회원 상태와 신청 관련 값은 `dv_usermeta`에 저장한다. 콘텐츠 본문과 상태는 `dv_posts`/`dv_postmeta`에, 분류는 term 계열 테이블에 저장한다. WordPress 코어 또는 다른 플러그인이 추가 테이블·옵션을 만들 수 있으므로 이 목록을 전체 DB 백업 범위의 대체물로 쓰지 않는다.

## Derma Vault 콘텐츠와 분류

| 항목 | 저장 위치 | 값/설명 |
| --- | --- | --- |
| 콘텐츠 유형 | `dv_posts.post_type` | `dv_video`, `dv_material`, `dv_seminar`, `dv_notice` |
| 영상 분류 | taxonomy | `dv_video_category` → `dv_video` |
| 자료 제품 | taxonomy | `dv_material_product` → `dv_material` |
| 자료 유형 | taxonomy | `dv_material_type` → `dv_material` |
| 공개 기간 | `dv_postmeta` | `derma_visible_from`, `derma_visible_until` (`Y-m-d H:i:s`) |
| 영상 메타 | `dv_postmeta` | `derma_vimeo_id`, `derma_presenter`, `derma_duration` |
| 자료 메타 | `dv_postmeta` | `derma_object_key`, `derma_mime_type`, `derma_download_allowed`; 내부 키는 `materials/`로 시작 |
| 세미나 메타 | `dv_postmeta` | `derma_seminar_starts_at`, `derma_seminar_ends_at`, `derma_seminar_location`, `derma_seminar_registration_url` |
| 공지 메타 | `dv_postmeta` | `derma_is_important` (`1`/`0`) |

`derma_allow_view`가 명시적으로 `0`인 자료는 서명 URL을 발급하지 않는다. 자료 포스트를 영구 삭제할 때 연결된 `materials/` 객체를 삭제하려고 시도하므로, 객체 보존이 필요하면 먼저 백업 절차를 검토한다.

## 회원 메타

| 메타 키 | 용도 |
| --- | --- |
| `derma_membership_status` | `pending`, `approved`, `rejected` |
| `derma_hospital`, `derma_phone` | 병원명과 정규화된 휴대전화 |
| `derma_identifier_type` | `medical_license` 또는 `business_registration` |
| `derma_identifier_ciphertext` | 암호화된 식별값; 평문을 저장하지 않음 |
| `derma_evidence_object_key` | 비공개 `evidence/` 객체 키 |
| `derma_evidence_delete_after` | ISO-8601 자동 삭제 예정 시각 |
| `derma_privacy_consent` | 동의 값 `1` |
| `derma_membership_rejection_reason` | 반려 시 사유 |

증빙 보관 작업은 만료된 `evidence/` 객체와 위의 증빙 관련 메타를 삭제한다. 식별값의 복호화는 WordPress 설치의 salt에 의존하므로 `wp-config.php`가 든 WordPress 코어 볼륨도 DB와 함께 보호한다.

## 전용 감사 테이블

플러그인은 활성화 시 `$wpdb->prefix . 'derma_vault_audit_log'`를 생성·업그레이드한다. 기본 접두사 예시는 `dv_derma_vault_audit_log`이며 현재 스키마 버전은 `3`이다.

| 열 | 설명 |
| --- | --- |
| `id` | unsigned bigint 자동 증가 기본 키 |
| `user_id`, `admin_id` | 대상 회원과 수행 관리자 ID (`admin_id`는 자료 접근에는 0) |
| `before_status`, `after_status`, `reason` | 회원 검토 전후 상태와 반려 사유 |
| `event_type` | `membership_change`, `registration_evidence_access`, `protected_material_access` |
| `material_id`, `result` | 자료 접근 대상과 `granted`/거부 결과 |
| `ip_hash`, `user_agent` | HMAC IP 해시와 정리·절단된 브라우저 정보 |
| `created_at` | UTC `datetime` |

`user_id`와 `material_id`에 인덱스가 있다. 감사 테이블에는 서명 URL, 증빙 객체 키, 식별값 평문을 기록하지 않는다.

## E2E 격리 경계

브라우저 E2E는 별도 데이터베이스가 아니라 **동일 DB의** `dv_e2e_20260905_` 접두사 테이블을 사용한다. 이는 현재 고정된 로컬 검증 전용 네임스페이스이며 애플리케이션 데이터 접두사와 섞어서는 안 된다. 자세한 시작·정리 경계는 [tests/E2E/README.md](../tests/E2E/README.md)를 따른다.

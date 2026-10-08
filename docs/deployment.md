# 배포

## 현재 구성

Docker Compose의 WordPress는 기존 `traefik_default`와 `mariadb_default` 외부 네트워크에 연결한다. `WP_DB_HOST=mariadb`는 컨테이너용 DB 주소이며 사용자 `.env`의 `DB_HOST`와 별개다. 다른 서버에서는 두 네트워크 이름과 `WP_DB_HOST`를 조정한다.

```bash
docker compose config --quiet
./scripts/verify-php.sh
docker compose up -d wordpress
docker compose ps wordpress
```

일반 `docker compose config`는 비밀번호를 출력하므로 사용하지 않는다. `.env`와 편집기 swap 파일, SQL dump는 커밋하지 않는다.

PHP 업로드 설정 변경 후 WordPress/E2E 컨테이너를 재생성하고 실제 로드된 10M 업로드·12M POST 제한을 확인한다. `docker compose exec -T wordpress php < tests/E2E/assert-upload-limits.php`로 검증하며, E2E 서비스에서도 같은 검증과 2MiB 초과 파일의 실제 가입 업로드를 수행한다.

기존 비공개 MinIO/S3 버킷을 미리 준비한다. 익명 `GetObject`와 `ListBucket`을 허용하지 않고, 앱 자격 증명에는 해당 버킷의 `materials/`, `evidence/` 경로에 필요한 권한만 부여한다. `./scripts/test-minio.sh`로 실제 서명 URL 읽기와 익명 읽기 거부를 확인하고 결과를 기록한다. 버킷 정책·익명 목록 거부는 운영자가 별도로 확인한다.

2026-09-06 기준 공개 MVP 대상은 `https://derma-demo.devfor.link`이며 WordPress 7.1이 설치되어 있다. 관리자 계정은 임시 이메일로 생성되었고 자격 증명은 저장소 밖의 무시된 런타임 파일에만 둔다. 해당 파일을 source, 출력, 백업, 티켓에 포함하지 않는다.

## 최초 설치

최초 관리자 이메일을 정한 후 WordPress 설치를 수행한다. 공개 웹 설치는 차단돼 있다. 아래 명령은 비밀번호를 대화식 입력받는다. 이미 설치돼 있으면 다시 실행하지 않는다.

```bash
docker compose run --rm wp-cli core is-installed
docker compose run --rm wp-cli core install \
  --url=https://derma-demo.devfor.link \
  --title='Derma Vault' \
  --admin_user=derma-admin \
  --admin_email='REPLACE_WITH_APPROVED_EMAIL' \
  --skip-email --prompt=admin_password
docker compose run --rm wp-cli option update timezone_string Asia/Seoul
docker compose run --rm wp-cli option update blog_public 0
```

코드와 의존성이 모두 배치된 뒤 플러그인·테마를 활성화한다. 아래 명령은 사용자 계정이나 기존 데이터를 초기화하지 않는다.

```bash
docker compose run --rm wp-cli plugin activate derma-vault
docker compose run --rm wp-cli theme activate derma-vault
docker compose run --rm wp-cli rewrite structure '/%postname%/'
docker compose run --rm wp-cli rewrite flush
```

## 검색과 영상

Relevanssi는 WordPress 플러그인 관리에서 설치·활성화한 뒤 영상·자료·공지·세미나와 허용 메타데이터만 색인한다. 가입 증빙과 회원 정보는 색인하지 않는다. 활성화 후 실제 한국어 검색과 미승인 계정 검색을 각각 검증한다. 코드에 연동 훅이 있다는 사실만으로 엔진 설치·색인 완료를 의미하지 않는다.

Vimeo의 해당 요금제와 계정에서 다운로드 설정·허용 임베드 도메인에 `derma-demo.devfor.link`를 지정한다. Vimeo 계정·실제 영상은 발주사가 제공해야 하며 웹서버 권한만으로 Vimeo 원본 접근을 완전히 제어하지 못한다.

## TLS, 도메인, cron

Traefik 라우터는 `TRAEFIK_HOST`, `TRAEFIK_ENTRYPOINTS`, `TRAEFIK_CERTRESOLVER`로 구성한다. 도메인의 DNS A/AAAA(또는 적절한 프록시) 레코드를 Traefik이 수신하는 호스트로 향하게 하고, `WP_URL`과 `TRAEFIK_HOST`를 같은 HTTPS 정식 도메인으로 맞춘다. 인증서 발급 전에는 해당 도메인의 80/443 도달성, Traefik 인증서 resolver, DNS를 각각 확인한다. 인증서 오류를 무시하는 `curl -k`는 검증으로 쓰지 않는다.

증빙 삭제 예약은 플러그인 활성화 시 WordPress daily cron 이벤트 `derma_vault_delete_expired_evidence`로 등록된다. 저트래픽 사이트에서 WP-Cron만으로는 실행 보장이 없으므로, 호스트 crontab 또는 동등한 스케줄러에서 WordPress 컨테이너 안의 PHP CLI로 `wp_cron()`을 실행하도록 운영자가 설정한다. 예시는 호스트의 프로젝트 디렉터리에서 실행하며 URL·비밀값은 명령행에 넣지 않는다.

```cron
*/5 * * * * docker compose --project-directory /ABSOLUTE/PATH/derma-vault exec -T wordpress php -r 'require "/var/www/html/wp-load.php"; wp_cron();' >/dev/null 2>&1
```

`/ABSOLUTE/PATH/derma-vault`는 실제 프로젝트 절대 경로로 바꾼다. cron 작업의 기본 작업 디렉터리에 의존하지 않는다. 스케줄러가 실제로 실행되었는지는 별도의 운영 로그와 만료된 비운영 증빙으로 검증한다. 이 문서는 cron 설정 또는 데이터 삭제가 이미 검증되었다고 주장하지 않는다.

## 운영 전 확인

SMTP 발신을 구성하고 실제 비밀번호 재설정 메일을 검증한다. WordPress 이미지와 의존성은 지원되는 버전으로 업데이트 후 회귀 검증한다. DB 백업과 WordPress 코어 볼륨의 `wp-config.php` 보존이 필요하다. 이 파일의 salt 손실은 기존 암호화 식별값 복구에 영향을 줄 수 있다.

TLS 검증은 인증서 검사를 끄지 않은 `curl`로 수행한다. DNS를 우회한 로컬 검증과 외부 DNS 접속 결과를 구분해 기록한다.

## Known gaps before production

- SMTP와 실제 비밀번호 재설정/알림 메일의 수신 검증이 없다.
- 실제 Vimeo 자산, 요금제 설정, 다운로드 정책, `derma-demo.devfor.link` 허용 임베드 도메인 검증이 없다.
- 개인정보 처리방침의 운영 주체, 담당 연락처, 확정 보유 기간과 법무 검토가 완료되지 않았다.
- 관리자용 Two Factor 플러그인의 설치 명령은 runbook에 있으나, 각 관리자 계정의 2FA 등록·복구 절차는 완료 근거가 없다.
- 백업은 정확한 인스턴스 테이블·객체·런타임 설정을 암호화하며 별도 오프라인 검증을 제공한다. 실제 복원 명령은 안전한 SQL 사전검증·격리 대상 검증 구현 전까지 항상 거부한다. 데이터 복원 및 앱 복구는 미완료이며 공개 HTTP 응답이나 백업 복호화 성공으로 대체할 수 없다.

## devfor.link 배포 파이프라인 (2026-10-08 검증)

```
[브라우저] → Cloudflare edge → cloudflared 터널 (51dea0da-…, CNAME은
`cloudflared tunnel route dns`로 생성) → Traefik :443
→ sablier-derma-vault@file (유휴 stop / 요청 wakeup) → derma-vault-wordpress-1
→ 공용 MariaDB `derma-vault`
```

- Cloudflared: `~/.cloudflared/config.yml` ingress에 `derma-demo.devfor.link →
  https://localhost:443`(`noTLSVerify`). 변경 후 `docker restart cloudflared`.
- `Dockerfile`: 커스텀 플러그인·테마·`vendor/`(composer --no-dev)와 고정 버전
  서드파티 플러그인(relevanssi 4.28.2, two-factor 0.16.0)을 이미지에 베이크.
  `docker/derma-init.sh`가 시작마다 `/opt/derma`를 docroot 볼륨에 동기화한다 —
  uploads와 `wp-config.php`(salt)는 유지된다. gitignore된 파일은 Portainer
  checkout에 없으므로 로컬 `compose.yaml` 바인드 마운트는 배포에 쓸 수 없다.
- `compose.deploy.yaml`: build 전용(`image:` 이름 없음 — Portainer pull 실패 방지),
  환경변수는 스택 Env로 주입. `S3_ENDPOINT`/`AWS_ENDPOINT*`는 서명 URL·리다이렉트
  검증 때문에 공개 `https://s3.devfor.link`를 사용한다.
- Portainer 스택: `derma-vault` (id 29, endpoint local/3),
  Git ref `refs/heads/feat/derma-vault-mvp`, compose `compose.deploy.yaml`.
- CD: `git tag vX.Y.Z && git push origin vX.Y.Z` → Forgejo repo webhook(id 27,
  events=push, branch_filter=`refs/tags/*`) → Portainer 스택 webhook →
  git pull + build + 재배포. `ForceUpdate`/`ForcePullImage`라 같은 커밋에
  태그만 붙여도 리빌드된다. 태그는 트리거일 뿐 배포 대상은 추적 브랜치 HEAD.
- 스택 webhook URL의 `<uuid>`는 인증 없는 트리거 — 외부 노출 금지.
  `POST /api/stacks/{id}/git`은 body의 `env`를 통째로 교체하므로 API 변경 시
  기존 `Env`를 GET해 그대로 포함할 것.
- 수동 재배포: Portainer UI → Stacks → derma-vault → Pull and redeploy.
- 검증: `docker logs portainer --since 10m | grep derma-vault`로 빌드/재생성
  확인, `curl -I https://derma-demo.devfor.link/`는 sablier가 멈춘 상태면
  wakeup 페이지를 먼저 반환한다.

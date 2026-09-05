# 실행 환경 확인 (2026-09-05)

현재 WordPress 컨테이너는 공용 `mariadb_default` 네트워크의 MariaDB에 연결한다. `DB_HOST=localhost`는 컨테이너 밖의 접속 정보이므로 Compose에서는 `WP_DB_HOST`(기본 `mariadb`)를 별도로 사용한다. 데이터베이스 이름·계정·비밀번호는 기존 `.env`의 값을 그대로 사용한다.

Composer 의존성은 `/var/www/html/vendor`로 읽기 전용 마운트한다. WordPress와 WP-CLI는 동일한 코어 볼륨 및 환경을 사용한다. 인증 salt는 공식 이미지가 `wp-config.php`에 생성한 난수 값을 유지하므로 코어 볼륨은 DB와 함께 백업해야 한다.

Traefik 네트워크는 `traefik_default`, 도메인은 `derma-demo.devfor.link`이다. 점검용 18080 포트는 127.0.0.1에만 바인딩한다. 공개 설치 마법사는 Apache에서 차단하며 최초 설치는 관리자 이메일 확정 후 WP-CLI로 수행한다.

## 확인된 상태

- 공용 DB 접속 성공, 최초 확인 시 테이블 0개.
- Compose 설정 검증 통과.
- 앞선 HTTPS 검증은 웹서버 응답만 확인했으며, WordPress 설치·회원 흐름 검증을 대신하지 않는다.
- 최초 관리자 이메일 확정과 WordPress 초기 설치가 남아 있다.
- 기본 WordPress 번들 코드가 아닌 프로젝트 플러그인에 PHPCS를 적용한다. 테마 PHP 문법과 브라우저 검증은 별도로 수행한다.

실제 콘텐츠·관리자 계정 없이 데모를 운영 완료라고 표시하지 않는다.

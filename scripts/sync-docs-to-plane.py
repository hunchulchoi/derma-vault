#!/usr/bin/env python3
"""
Derma Vault Documentation Sync to Plane.
Converts EVERY documentation markdown file in docs/ and root to full HTML
and synchronizes them as top-level visible pages in Plane.
"""

import json
import subprocess
import sys
from pathlib import Path

try:
    import markdown
except ImportError:
    print("Error: 'markdown' package required. Run with: uv run --with markdown python3 scripts/sync-docs-to-plane.py")
    sys.exit(1)

WORKSPACE_ROOT = Path(__file__).resolve().parent.parent

# All documentation files in docs/ and related project documentation
DOC_DEFINITIONS = [
    # Main Hub
    {
        "id_key": "hub",
        "title": "🏛️ [전체 문서 허브] Derma Vault 프로젝트 종합 가이드",
        "file": None,
        "emoji": "127963",
        "color": "#175C50",
        "label": "Architecture",
        "custom_content": """# Derma Vault 프로젝트 종합 문서 허브

**Derma Vault**는 거래처 피부과 의료진을 대상으로 한 회원제 프리미엄 교육 및 제품 콘텐츠 아카이브 서비스입니다.
저장소 내의 모든 기획, 요구사항, DB 스키마, 배포/운영, 검증 및 벤치마킹 문서 전문이 Plane에 등록되어 있습니다.

---

## 📌 핵심 프로젝트 정보

| 항목 | 상세 내용 |
| --- | --- |
| **서비스명** | Derma Vault (의료진 회원제 콘텐츠 아카이브) |
| **공개 데모 URL** | https://derma-demo.devfor.link |
| **기술 스택** | WordPress 7.1, PHP 8.3, MariaDB 11.4, MinIO (S3 호환), Vimeo, Relevanssi, Traefik, Docker |
| **인증/보안 모델** | 관리자 수동 승인(`pending` → `approved`), 암호화된 식별정보, 120초 단기 서명 URL, 화면 워터마크 |
| **검증 상태** | 78/79 PHP 테스트 통과, 14개 E2E 브라우저 회귀 테스트 통과, 실데이터 암호화 백업 검증 완료 |

---

## 📚 전체 등록 문서 목록 (전문 열람 가능)

### 1. 기획 및 요구사항
* **[요구사항 명세서]** `docs/requirements.md` — 승인된 MVP 요구사항, 회원 승인 흐름, 보안 경계
* **[제품 정의서]** `PRODUCT.md` — 서비스 목적, 대상 사용자, 플랫폼, 핵심 원칙 및 제약 사항
* **[MVP 상세 설계]** `docs/superpowers/specs/2026-09-04-derma-vault-mvp-design.md` — MVP 시스템 아키텍처, 엔드포인트 설계
* **[MVP 구현 계획]** `docs/superpowers/plans/2026-09-04-derma-vault-mvp.md` — 8개 구현 작업(Task 1~8) 계획 및 TDD 규격
* **[동종업계 벤치마킹]** `docs/benchmarking-medical-device-portals.md` — 클래시스, 루트로닉 등 병원 자료실 및 다운로드 방식 분석

### 2. UI/UX 및 디자인 시스템
* **[디자인 시스템]** `DESIGN.md` — 한국형 편집형 아카이브, 컬러 토큰, Pretendard 타이포그래피, 레이아웃
* **[화면 맵 & 라우팅]** `docs/screen-map.md` — 비회원, 승인대기, 승인회원, 관리자별 접근 가능 화면 및 라우팅
* **[디자인 유형 분석]** `docs/design-archetypes-analysis.md` — 한국형 에디토리얼 아카이브 및 업계 4대 유형 비교 분석

### 3. 데이터베이스 및 기술 아키텍처
* **[DB 스키마 명세서]** `docs/database-schema.md` — MariaDB 테이블 구조, CPT, 메타데이터 키, 감사 로그
* **[개발 개요 & 퀵스타트]** `README.md` — 프로젝트 구조, 로컬 환경 구동법, CLI 명령어 모음

### 4. 인프라 배포 및 운영
* **[배포 가이드]** `docs/deployment.md` — Docker Compose 환경, Traefik TLS, MinIO S3 및 MariaDB 연동
* **[운영 가이드]** `docs/operations.md` — 회원 심사 절차, 콘텐츠 발행, 검색 색인 점검, 장애 대응
* **[백업 및 복구 절차]** `docs/backup-restore.md` — 데이터베이스 암호화 백업/복원, MinIO 객체 동기화, 무결성 검증
* **[런타임 상태 확인]** `docs/runtime-status.md` — 2026-09-06 기준 데모 사이트 설치 및 런타임 상태 확인 기록

### 5. 품질 검증 및 작업 리포트
* **[E2E 테스트 가이드]** `tests/E2E/README.md` — Playwright 기반 브라우저 E2E 검증 절차 및 실행법
* **[통합 검증 보고서]** `docs/verification-2026-09-06.md` — 11개 영역 상세 검증 결과 및 통과 기록
* **[백엔드 런타임 진단]** `ledger/runtime-backend-report.md` — MariaDB 접속, 컨테이너 네트워크, PHP 런타임 진단
* **[Task 8 실행 보고서]** `ledger/task8-report.md` — 데모 배포 리허설, 회원 등록 및 승인 플로우 종단간 검증
"""
    },

    # --- docs/ Directory Files ---
    {
        "id_key": "doc_wishket_rfp",
        "title": "📋 [위시켓 의뢰 공고 원문] docs/wishket-rfp.md",
        "file": "docs/wishket-rfp.md",
        "emoji": "128203",
        "color": "#175C50",
        "label": "Product",
    },
    {
        "id_key": "doc_requirements",
        "title": "📑 [요구사항 명세] docs/requirements.md",
        "file": "docs/requirements.md",
        "emoji": "128195",
        "color": "#175C50",
        "label": "Product",
    },
    {
        "id_key": "doc_db_schema",
        "title": "🗄️ [DB 스키마 명세] docs/database-schema.md",
        "file": "docs/database-schema.md",
        "emoji": "128452",
        "color": "#2563EB",
        "label": "Database",
    },
    {
        "id_key": "doc_deployment",
        "title": "🐳 [배포 가이드] docs/deployment.md",
        "file": "docs/deployment.md",
        "emoji": "128051",
        "color": "#7C3AED",
        "label": "DevOps",
    },
    {
        "id_key": "doc_operations",
        "title": "🛠️ [운영 가이드] docs/operations.md",
        "file": "docs/operations.md",
        "emoji": "128736",
        "color": "#7C3AED",
        "label": "DevOps",
    },
    {
        "id_key": "doc_backup_restore",
        "title": "💾 [백업 및 복구] docs/backup-restore.md",
        "file": "docs/backup-restore.md",
        "emoji": "128190",
        "color": "#7C3AED",
        "label": "DevOps",
    },
    {
        "id_key": "doc_runtime_status",
        "title": "⚡ [런타임 상태] docs/runtime-status.md",
        "file": "docs/runtime-status.md",
        "emoji": "9889",
        "color": "#7C3AED",
        "label": "DevOps",
    },
    {
        "id_key": "doc_screen_map",
        "title": "🗺️ [화면 맵 & 라우팅] docs/screen-map.md",
        "file": "docs/screen-map.md",
        "emoji": "128506",
        "color": "#D97706",
        "label": "Design",
    },
    {
        "id_key": "doc_verification",
        "title": "📊 [통합 검증 보고서] docs/verification-2026-09-06.md",
        "file": "docs/verification-2026-09-06.md",
        "emoji": "128202",
        "color": "#059669",
        "label": "QA/Testing",
    },
    {
        "id_key": "doc_benchmarking",
        "title": "🔎 [동종업계 벤치마킹] docs/benchmarking-medical-device-portals.md",
        "file": "docs/benchmarking-medical-device-portals.md",
        "emoji": "128269",
        "color": "#175C50",
        "label": "Product",
    },
    {
        "id_key": "doc_design_archetypes",
        "title": "🎨 [디자인 유형 분석] docs/design-archetypes-analysis.md",
        "file": "docs/design-archetypes-analysis.md",
        "emoji": "127912",
        "color": "#D97706",
        "label": "Design",
    },
    {
        "id_key": "doc_mvp_spec",
        "title": "📐 [MVP 상세 설계 스펙] docs/superpowers/specs/2026-09-04-derma-vault-mvp-design.md",
        "file": "docs/superpowers/specs/2026-09-04-derma-vault-mvp-design.md",
        "emoji": "128208",
        "color": "#175C50",
        "label": "Product",
    },
    {
        "id_key": "doc_mvp_plan",
        "title": "📝 [MVP 구현 계획] docs/superpowers/plans/2026-09-04-derma-vault-mvp.md",
        "file": "docs/superpowers/plans/2026-09-04-derma-vault-mvp.md",
        "emoji": "128221",
        "color": "#175C50",
        "label": "Product",
    },

    # --- Root & Ledger Documentation Files ---
    {
        "id_key": "doc_product",
        "title": "🎯 [제품 정의서] PRODUCT.md",
        "file": "PRODUCT.md",
        "emoji": "127919",
        "color": "#175C50",
        "label": "Product",
    },
    {
        "id_key": "doc_design",
        "title": "✨ [디자인 시스템 가이드] DESIGN.md",
        "file": "DESIGN.md",
        "emoji": "10024",
        "color": "#D97706",
        "label": "Design",
    },
    {
        "id_key": "doc_readme",
        "title": "💻 [개발 환경 및 아키텍처 개요] README.md",
        "file": "README.md",
        "emoji": "128187",
        "color": "#2563EB",
        "label": "Architecture",
    },
    {
        "id_key": "doc_e2e_readme",
        "title": "🧪 [E2E 브라우저 테스트 가이드] tests/E2E/README.md",
        "file": "tests/E2E/README.md",
        "emoji": "129514",
        "color": "#059669",
        "label": "QA/Testing",
    },
    {
        "id_key": "doc_backend_report",
        "title": "🩺 [백엔드 런타임 진단 보고서] ledger/runtime-backend-report.md",
        "file": "ledger/runtime-backend-report.md",
        "emoji": "129658",
        "color": "#059669",
        "label": "QA/Testing",
    },
    {
        "id_key": "doc_task8_report",
        "title": "📜 [Task 8 보안/운영 실행 보고서] ledger/task8-report.md",
        "file": "ledger/task8-report.md",
        "emoji": "128220",
        "color": "#059669",
        "label": "QA/Testing",
    },
]

LABEL_DEFINITIONS = [
    {"name": "Product", "color": "#175C50", "description": "제품 기획 및 요구사항 관련 문서"},
    {"name": "Design", "color": "#D97706", "description": "UI/UX 및 디자인 시스템 관련 문서"},
    {"name": "Architecture", "color": "#2563EB", "description": "시스템 구조 및 기술 스택 관련 문서"},
    {"name": "Database", "color": "#4F46E5", "description": "데이터베이스 및 스키마 관련 문서"},
    {"name": "DevOps", "color": "#7C3AED", "description": "인프라, 배포 및 운영 관련 문서"},
    {"name": "QA/Testing", "color": "#059669", "description": "테스트, 검증 및 감사 리포트"},
]


def convert_markdown_to_html(md_text, file_path=None, label=None):
    html_body = markdown.markdown(
        md_text,
        extensions=[
            "fenced_code",
            "tables",
            "nl2br",
            "sane_lists",
        ],
    )

    meta_header = ""
    if file_path:
        meta_header = f"""
<div style="background-color: #F7F6F2; border-left: 4px solid #175C50; padding: 10px 16px; margin-bottom: 24px; border-radius: 0 4px 4px 0;">
    <span style="color: #606761; font-size: 0.9em;">📂 저장소 원본 위치: <code>{file_path}</code></span>
    &nbsp;|&nbsp; <span style="background-color: #E6EEEA; color: #175C50; padding: 2px 6px; border-radius: 4px; font-weight: bold; font-size: 0.85em;">{label or 'Docs'}</span>
</div>
"""
    return meta_header + html_body


def prepare_pages_data():
    pages = []
    for doc in DOC_DEFINITIONS:
        if doc["file"]:
            file_path = WORKSPACE_ROOT / doc["file"]
            if not file_path.exists():
                print(f"Warning: File {file_path} does not exist! Skipping.")
                continue
            with open(file_path, "r", encoding="utf-8") as f:
                md_content = f.read()
            html_content = convert_markdown_to_html(
                md_content,
                file_path=doc["file"],
                label=doc["label"],
            )
        else:
            html_content = convert_markdown_to_html(
                doc.get("custom_content", ""),
                file_path=None,
                label=doc["label"],
            )

        pages.append({
            "id_key": doc["id_key"],
            "title": doc["title"],
            "html": html_content,
            "emoji": doc.get("emoji", "128196"),
            "color": doc.get("color", "#175C50"),
            "label": doc.get("label"),
        })
    return pages


def main():
    pages = prepare_pages_data()
    payload = {
        "labels": LABEL_DEFINITIONS,
        "pages": pages,
    }
    payload_json = json.dumps(payload, ensure_ascii=False)

    import_script = """
import json
import sys
from django.utils import timezone
from plane.db.models import Project, Workspace, User, Page, ProjectPage, Label, PageLabel

PROJECT_ID = '09268879-18e5-4793-ab4b-9993a1d40089'
USER_ID = '10a788ab-e266-4260-974d-2ce4d2176499'

data = json.loads(sys.stdin.read())
project = Project.objects.get(id=PROJECT_ID)
workspace = project.workspace
user = User.objects.get(id=USER_ID)

# 1. Labels
label_map = {}
for lbl in data.get('labels', []):
    label_obj, _ = Label.objects.update_or_create(
        workspace=workspace,
        project=project,
        name=lbl['name'],
        defaults={
            'color': lbl['color'],
            'description': lbl.get('description', ''),
            'created_by': user,
            'updated_by': user,
        }
    )
    label_map[lbl['name']] = label_obj

# 2. Clean up old summary category wrappers if any exist
old_category_titles = [
    '01. 제품 기획 및 요구사항',
    '02. UI/UX 및 디자인 시스템',
    '03. 시스템 아키텍처 및 데이터베이스',
    '04. 인프라 배포 및 운영',
    '05. 품질 검증 및 작업 리포트',
    '00. [종합 안내] Derma Vault 프로젝트 문서 센터'
]
old_pages = Page.objects.filter(projects=project, name__in=old_category_titles)
for op in old_pages:
    ProjectPage.objects.filter(project=project, page=op).delete()
    op.delete()

# Also remove previous numbered pages to replace with clean titles
Page.objects.filter(projects=project, name__startswith='01-').delete()
Page.objects.filter(projects=project, name__startswith='02-').delete()
Page.objects.filter(projects=project, name__startswith='03-').delete()
Page.objects.filter(projects=project, name__startswith='04-').delete()
Page.objects.filter(projects=project, name__startswith='05-').delete()

pages_data = data.get('pages', [])

for idx, pdata in enumerate(pages_data):
    title = pdata['title']
    html = pdata['html']
    emoji_val = pdata.get('emoji', '128196')
    color = pdata.get('color', '#175C50')
    logo_props = {"in_use": "emoji", "emoji": {"value": str(emoji_val)}}

    # Update or create with parent=None so it is ALWAYS visible in Plane
    existing_pp = ProjectPage.objects.filter(project=project, page__name=title).select_related('page').first()
    if existing_pp:
        page = existing_pp.page
        page.description_html = html
        page.logo_props = logo_props
        page.color = color
        page.access = Page.PUBLIC_ACCESS
        page.parent = None
        page.sort_order = 1000 + idx * 10
        page.updated_by = user
        page.updated_at = timezone.now()
        page.save()
        print(f"[Updated] {title}")
    else:
        page = Page.objects.create(
            workspace=workspace,
            name=title,
            description_html=html,
            logo_props=logo_props,
            color=color,
            access=Page.PUBLIC_ACCESS,
            parent=None,
            sort_order=1000 + idx * 10,
            owned_by=user,
            created_by=user,
            updated_by=user,
        )
        ProjectPage.objects.create(
            workspace=workspace,
            project=project,
            page=page,
            created_by=user,
            updated_by=user,
        )
        print(f"[Created] {title}")

    label_name = pdata.get('label')
    if label_name and label_name in label_map:
        PageLabel.objects.get_or_create(page=page, label=label_map[label_name], workspace=workspace, defaults={'created_by': user, 'updated_by': user})

# Ensure all pages have parent=None
Page.objects.filter(projects=project).update(parent=None)

print(f"Plane Sync Complete: {len(pages_data)} full document pages published!")
"""

    p = subprocess.Popen(
        ["docker", "exec", "-i", "plane-api-1", "python", "manage.py", "shell", "-c", import_script],
        stdin=subprocess.PIPE,
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
        text=True,
    )
    stdout, stderr = p.communicate(input=payload_json)
    if p.returncode != 0:
        print(f"Error executing import: {stderr}")
        sys.exit(p.returncode)
    print(stdout)


if __name__ == "__main__":
    main()

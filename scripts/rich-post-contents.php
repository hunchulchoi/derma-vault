<?php
/**
 * Rich demonstration post contents with figures, images, timetables, and callouts.
 * Used by seed-demo.php and update-rich-content.php.
 */
declare(strict_types=1);

return [
    // Seminars
    'demo-seminar-upcoming' => <<<HTML
<p class="content-callout"><strong>[시연용 가상 예시 안내]</strong> 본 세미나는 의료진을 위한 학술 정보 공유 흐름을 보여주는 시연용 콘텐츠입니다. 실제 임상 데이터나 특정 장비의 치료 효능을 보증하지 않습니다.</p>

<figure>
  <img src="/wp-content/themes/derma-vault/assets/images/content/seminar-stage-hero.jpg" alt="2026 하반기 가을 라이브 세미나 메인 심포지엄 전경" width="1280" height="720" loading="eager">
  <figcaption>2026 하반기 메디컬 라이브 세미나 메인 심포지엄 홀 (시연 예시 전경)</figcaption>
</figure>

<h2>세미나 개요 및 핵심 안건</h2>
<p>이번 가을 라이브 세미나는 고주파(Monopolar RF) 리프팅 장비 운용 시 환자 대면 상담 프레임워크와 케이스별 맞춤형 접근법을 심도 있게 다룹니다. 개원가에서 흔히 직면하는 환자의 통증 민감도 대응, 피부 두께에 따른 팁 선택 기준, 시술 전후 기대치 관리 프로세스를 단계별로 정리합니다.</p>

<h3>진행 프로그램 (Timetable)</h3>
<table>
  <thead>
    <tr>
      <th style="width: 25%;">시간</th>
      <th style="width: 45%;">세션 주제</th>
      <th style="width: 30%;">연자 / 진행</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>14:00 ~ 14:10</strong></td>
      <td>개회 및 세미나 오리엔테이션</td>
      <td>학술운영팀 좌장</td>
    </tr>
    <tr>
      <td><strong>14:10 ~ 14:50</strong></td>
      <td>[세션 1] 고주파 리프팅의 작용 기전과 상담 핵심 체크포인트</td>
      <td>예시 연자 김민서 원장<br><span class="muted" style="font-size:12px;">예시 더마클리닉 대표원장</span></td>
    </tr>
    <tr>
      <td><strong>14:50 ~ 15:30</strong></td>
      <td>[세션 2] 부위별 적정 에너지 설정 및 안전 운용 프로토콜</td>
      <td>예시 학술팀 이건우 파트장<br><span class="muted" style="font-size:12px;">임상지원부 수석연구원</span></td>
    </tr>
    <tr>
      <td><strong>15:30 ~ 15:50</strong></td>
      <td>실시간 라이브 Q&A 및 개원가 다빈도 질문 답변</td>
      <td>전체 연자 및 패널</td>
    </tr>
    <tr>
      <td><strong>15:50 ~ 16:00</strong></td>
      <td>폐회 및 VOD 다시보기 전환 일정 안내</td>
      <td>학술운영팀</td>
    </tr>
  </tbody>
</table>

<h3>참가 및 접속 안내</h3>
<ul>
  <li><strong>참가 대상:</strong> Derma Vault 정회원 승인이 완료된 의료진 및 병의원 관계자</li>
  <li><strong>접속 방법:</strong> 사전등록(RSVP) 완료 시 행사 1일 전 및 시작 1시간 전 등록된 휴대폰/이메일로 라이브 스트리밍 접속 링크(Zoom 웨비나)가 발송됩니다.</li>
  <li><strong>다시보기 지원:</strong> 실시간 세미나 종료 후 편집을 거쳐 7영업일 이내에 '영상 아카이브'에 VOD로 등록되어 언제든 다시 시청하실 수 있습니다.</li>
</ul>

<div class="content-callout is-info">
  <strong>실시간 질의응답 참여 팁</strong><br>
  강의 중 궁금하신 점은 Zoom Q&A 창을 통해 실시간으로 남겨주시면 세션 종료 후 질의응답 시간에 연자가 직접 답변해 드립니다.
</div>
HTML,

    'demo-seminar-skinbooster' => <<<HTML
<p class="content-callout"><strong>[시연용 가상 예시 안내]</strong> 본 콘텐츠는 복합 시술 스터디 과정을 예시하기 위한 시연용 자료입니다. 실제 의학적 처방 기준이나 제품 효능을 담보하지 않습니다.</p>

<figure>
  <img src="/wp-content/themes/derma-vault/assets/images/content/seminar-workshop-demo.jpg" alt="스킨부스터 병합요법 핸즈온 시연 세션" width="1280" height="720" loading="lazy">
  <figcaption>스킨부스터 병합요법 핸즈온 워크숍 라이브 시연 (시연용 예시 이미지)</figcaption>
</figure>

<h2>주요 세미나 주제</h2>
<p>에너지 기반 장비(EBD) 시술과 스킨부스터 주입 요법의 병합 시너지를 극대화하기 위한 임상적 고려사항을 정리합니다. 리프팅 에너지 조사 전후 스킨부스터 주입 타이밍, 피부 층별 타깃 전략, 멍과 붓기 등 다운타임을 줄이기 위한 원내 사후 케어 프로토콜을 실제 임상 케이스 중심으로 논의합니다.</p>

<h3>커리큘럼 요약</h3>
<div class="step-box">
  <div class="step-num">1</div>
  <div class="step-content">
    <h4>에너지 기반 리프팅과 스킨부스터의 병합 기전</h4>
    <p>열 손상 반응 후 콜라겐 리모델링 주기와 피부 장벽 회복 물질의 상호 보완 작용에 대한 이론적 고찰</p>
  </div>
</div>
<div class="step-box">
  <div class="step-num">2</div>
  <div class="step-content">
    <h4>환자 피부 타입별 복합 프로그램 설계</h4>
    <p>피부 두께, 탄력 저하 정도, 건조감 등 주 호소 증상에 따른 시술 순서 및 파라미터 차별화 가이드</p>
  </div>
</div>
<div class="step-box">
  <div class="step-num">3</div>
  <div class="step-content">
    <h4>라이브 데모 리뷰 & 질의응답</h4>
    <p>실제 핸즈온 시연 녹화본을 프레임별로 함께 분석하며 니들 각도, 주입 깊이, 원내 주의사항 체크</p>
  </div>
</div>

<p class="muted" style="font-size:13px; margin-top:24px;">※ 본 세미나는 종료 후 요약 강의록 및 VOD가 등록될 예정입니다.</p>
HTML,

    'demo-seminar-combo' => <<<HTML
<p class="content-callout"><strong>[시연용 가상 예시 안내]</strong> 본 심포지엄 일정은 사전등록 및 오프라인 행사 연동 시스템을 테스트하기 위한 가상의 시연 안내입니다.</p>

<figure>
  <img src="/wp-content/themes/derma-vault/assets/images/content/seminar-stage-hero.jpg" alt="하이브리드 메디컬 심포지엄 사전안내 전경" width="1280" height="720" loading="lazy">
  <figcaption>온·오프라인 하이브리드 심포지엄 메인 무대 (시연 예시 전경)</figcaption>
</figure>

<h2>하이브리드 심포지엄 개최 안내</h2>
<p>개원가 원장님들을 모시고 최신 리프팅 및 색소 치료 병합 테크닉의 연구 성과를 공유하는 정기 심포지엄이 개최됩니다. 본 행사는 현장 참석과 온라인 라이브 스트리밍이 동시에 진행되는 하이브리드 형식으로 운영됩니다.</p>

<h3>행사 세부 안내</h3>
<table>
  <tbody>
    <tr>
      <th style="width:25%;">일시</th>
      <td>2026년 하반기 예정 (상세 일정은 사전등록자 대상 개별 공지)</td>
    </tr>
    <tr>
      <th>장소</th>
      <td>예시 서울 컨퍼런스홀 3층 그랜드볼룸 / 온라인 동시 생중계</td>
    </tr>
    <tr>
      <th>참가 정원</th>
      <td>현장 참석 선착순 120명 / 온라인 참여 500명 제한</td>
    </tr>
    <tr>
      <th>주요 구성</th>
      <td>기조 강연 3세션, 임상 패널 토론, 최신 핸드피스 시연 부스 운영</td>
    </tr>
  </tbody>
</table>

<div class="content-callout is-info">
  <strong>현장 참석 등록 유의사항</strong><br>
  현장 좌석은 원활한 진행을 위해 선착순 마감되며, 등록 완료 후 참석 확정 문자를 수신하신 분에 한해 명찰이 발급됩니다.
</div>
HTML,

    'demo-seminar-symposium-autumn' => <<<HTML
<p class="content-callout"><strong>[시연용 가상 예시 안내]</strong> 하반기 정기 학술 심포지엄 시스템 테스트용 가상 일정입니다. 실제 행사 개최 및 상업적 목적이 없습니다.</p>

<figure>
  <img src="/wp-content/themes/derma-vault/assets/images/content/seminar-stage-hero.jpg" alt="항노화 리프팅 임상 심포지엄" width="1280" height="720" loading="lazy">
  <figcaption>항노화 리프팅 정기 학술 심포지엄 메인 홀 (시연 예시)</figcaption>
</figure>

<h2>심포지엄 프로그램 소개</h2>
<p>피부 노화 메커니즘에 대응하는 고주파 및 하이푸(HIFU) 에너지를 복합 활용하여 임상적 만족도를 높인 1년 추적 연구 결과를 공유합니다. 다양한 연령대 및 피부 두께별 최적 조사 벡터에 관한 심도 있는 발표가 준비되어 있습니다.</p>

<h3>주요 세션 구성</h3>
<ul>
  <li><span class="content-badge">세션 1</span> 연령별 피부 탄력 저하 패턴과 벡터 기반 디자인 가이드</li>
  <li><span class="content-badge">세션 2</span> 표피 냉각 시스템(Cooling) 최적화를 통한 시술 안정성 확보</li>
  <li><span class="content-badge">세션 3</span> 300례 이상 장기 임상 추적 결과 및 환자 만족도 지표 분석</li>
  <li><span class="content-badge">특별 패널</span> 개원가 시술 상담 노하우 및 부작용 예방 가이드라인</li>
</ul>
HTML,

    'demo-seminar-past' => <<<HTML
<p class="content-callout"><strong>[시연용 가상 예시 안내]</strong> 지난 라이브 세미나가 성공적으로 종료되어 VOD로 전환된 상태를 보여주는 시연용 아카이브 기록입니다.</p>

<h2>세미나 종료 및 VOD 전환 완료</h2>
<p>지난 여름 진행되었던 '기초 리프팅 임상 세미나'가 성황리에 종료되었습니다. 실시간 라이브에 참석하지 못하셨거나 주요 내용을 복습하고자 하시는 회원님들을 위해 <strong>[영상 아카이브]</strong> 메뉴에 온디맨드 VOD가 등록되었습니다.</p>

<div class="content-callout is-info">
  <strong>VOD 시청 안내</strong><br>
  영상 아카이브 메뉴의 <em>[고주파 리프팅 기초 웨비나 VOD]</em>를 통해 전체 강의 녹화본을 챕터별로 편리하게 시청하실 수 있습니다. 발표 슬라이드 요약본은 [자료 라이브러리]에서 열람 가능합니다.
</div>

<h3>세미나 주요 요약 포인트</h3>
<ul>
  <li>기초 에너지 원리 및 조직 반응 단계별 변화</li>
  <li>상담 시 환자 개별 피부 특성 진단 체크리스트</li>
  <li>시술 직후 쿨링 및 보습 홈케어 가이드라인</li>
</ul>
HTML,

    // Materials
    'demo-material-pop-a' => <<<HTML
<p class="content-callout"><strong>[의료기기 광고 심의필 시연 안내]</strong> 본 브로슈어는 가상의 사전심의 승인 번호(DV-DEMO-2026-001)를 가정한 시연용 원본입니다. 의료광고 가이드라인 준수를 위해 원본 텍스트와 디자인을 임의로 변경하지 마시고 원본 규격 그대로 인쇄하여 비치해 주십시오.</p>

<figure>
  <img src="/wp-content/themes/derma-vault/assets/images/content/clinic-pop-brochure.jpg" alt="원내 비치용 리프트프로 3단 브로슈어" width="1280" height="720" loading="eager">
  <figcaption>원내 대기실 아크릴 거치대용 리프트프로 3단 접지 브로슈어 (시연 규격)</figcaption>
</figure>

<h2>자료 소개 및 원내 활용 가이드</h2>
<p>환자가 대기실 및 상담실에서 시술 전 리프팅 원리와 소요 시간, 일상 복귀 과정을 쉽게 이해할 수 있도록 구성된 3단 접지 리플렛입니다. 전문적인 의학 용어를 환자의 눈높이에 맞춰 직관적인 인포그래픽으로 풀어내 원내 상담 실장 및 코디네이터의 설명 효율을 극대화합니다.</p>

<h3>권장 인쇄 및 제작 사양</h3>
<table>
  <thead>
    <tr>
      <th style="width: 30%;">구분</th>
      <th style="width: 70%;">권장 제작 스펙</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>완성 규격</strong></td>
      <td>A4 3단 접지 (접지 후: 100 × 210 mm / 펼침: 297 × 210 mm)</td>
    </tr>
    <tr>
      <td><strong>용지 재질</strong></td>
      <td>랑데뷰 울트라화이트 210g/m² 또는 스노우지 250g/m²</td>
    </tr>
    <tr>
      <td><strong>후가공 옵션</strong></td>
      <td>표면 무광 라미네이팅(단면/양면 코팅), 2줄 오시 및 접지가공</td>
    </tr>
    <tr>
      <td><strong>인쇄 컬러</strong></td>
      <td>양면 4도(CMYK) 오프셋 고품질 정밀 인쇄 권장</td>
    </tr>
  </tbody>
</table>

<h3>원내 비치 추천 위치</h3>
<ul>
  <li><strong>1. 접수·수납 데스크:</strong> 내원 고객이 첫 접수 시 자연스럽게 집어갈 수 있는 아크릴 투명 스탠드 거치</li>
  <li><strong>2. 1:1 상담실 테이블:</strong> 상담 전 환자가 시술 프로세스와 주의사항을 미리 살펴볼 수 있는 상담 패드 옆 비치</li>
  <li><strong>3. 대기 라운지 매거진 랙:</strong> 마취 크림 도포 후 대기 시간 동안 가볍게 읽어볼 수 있는 테이블 위 비치</li>
</ul>

<div class="content-callout is-warning">
  <strong>주의사항: 텍스트 및 이미지 임의 편집 금지</strong><br>
  원내 로고를 삽입하고자 하실 경우 지정된 하단 병원 스탬프 영역(60 × 20 mm)에만 날인 또는 스티커 부착을 권장하며, 본문의 심의 승인 문구를 임의로 삭제하거나 과장 문구를 추가할 수 없습니다.
</div>
HTML,

    'demo-material-pop-poster' => <<<HTML
<p class="content-callout"><strong>[시연용 가상 예시 자료]</strong> 대기실 및 원내 벽면 게시용 A3 포스터 시연용 고해상도 인쇄 파일입니다. 실제 환자 유인 목적이 아닌 데모 인터페이스 시연물입니다.</p>

<h2>원내 게시용 포스터 활용 안내</h2>
<p>피코초 레이저의 빠른 조사 속도와 열 손상 최소화 콘셉트를 모던한 비주얼로 표현한 원내 인테리어 겸용 포스터입니다. 병원 인테리어 톤앤매너를 해치지 않는 절제된 컬러 팔레트를 적용했습니다.</p>

<h3>포스터 출력 사양 안내</h3>
<ul>
  <li><strong>출력 규격:</strong> A3 (297 × 420 mm) / 재단 여돌 2mm 포함</li>
  <li><strong>권장 용지:</strong> 아르떼 또는 르느와르 230g/m² 고급 무광지</li>
  <li><strong>추천 프레임:</strong> 슬림 알루미늄 블랙/샴페인골드 메탈 프레임</li>
  <li><strong>게시 공간:</strong> 피부관리실 복도 월, 레이저 대기 공간, 상담실 벽면</li>
</ul>
HTML,

    'demo-material-did-loop' => <<<HTML
<p class="content-callout"><strong>[시연용 디지털 사이니지 안내]</strong> 대기실 모니터 및 DID(Digital Information Display) 루핑 영상 재생 설정 가이드입니다.</p>

<h2>원내 DID 디스플레이 최적 세팅 가이드</h2>
<p>대기실 TV 또는 천장형 DID 모니터에 자막 기반으로 소리 없이 무한 반복(Looping) 재생할 수 있는 영상 규격과 셋톱박스 권장 설정을 안내합니다.</p>

<h3>디스플레이 권장 설정표</h3>
<table>
  <thead>
    <tr>
      <th style="width:30%;">항목</th>
      <th style="width:70%;">설정 기준</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>해상도 / 비율</strong></td>
      <td>1920 × 1080 Full HD (16:9 가로형)</td>
    </tr>
    <tr>
      <td><strong>코덱 / 포맷</strong></td>
      <td>H.264 / MP4 (프로파일: High@L4.1, 30fps)</td>
    </tr>
    <tr>
      <td><strong>비트레이트</strong></td>
      <td>VBR 8,000 ~ 12,000 kbps (2-pass 권장)</td>
    </tr>
    <tr>
      <td><strong>오디오 트랙</strong></td>
      <td>음소거(Muted) 처리 — 대기실 정숙 유지를 위해 100% 자막 진행</td>
    </tr>
  </tbody>
</table>
HTML,

    'demo-material-sns-kit' => <<<HTML
<p class="content-callout"><strong>[시연용 온라인 홍보 가이드]</strong> 병의원 공식 인스타그램, 블로그, 카카오톡 채널에 활용 가능한 디지털 배너 키트 안내서입니다.</p>

<h2>소셜 미디어 채널별 최적 해상도</h2>
<p>모바일 디바이스에서 최적의 가독성을 유지할 수 있도록 텍스트 비율과 여백을 조정한 규격별 이미지 템플릿 세트입니다.</p>

<ul>
  <li><strong>인스타그램 피드용:</strong> 1080 × 1080 px (1:1 정사각형 포맷)</li>
  <li><strong>인스타그램 스토리/릴스용:</strong> 1080 × 1920 px (9:16 풀스크린 버티컬 포맷)</li>
  <li><strong>네이버 블로그 썸네일:</strong> 1200 × 628 px (1.91:1 가로형 카드뉴스 포맷)</li>
</ul>
HTML,

    'demo-material-clinical-slide' => <<<HTML
<p class="content-callout"><strong>[회원 전용 보안 열람 자료]</strong> 본 슬라이드 요약본은 연자의 학술 지적재산권 보호를 위해 뷰어 열람 시 회원 정보 워터마크가 동적 표시됩니다. 외부 유출 및 화면 캡처는 금지됩니다.</p>

<h2>발표 슬라이드 챕터 요약</h2>
<p>라이브 웨비나에서 다루었던 핵심 임상 슬라이드 35장을 집약한 PDF 핸드아웃입니다. 원내 의료진 스터디 및 직원 내부 교육용으로 열람하실 수 있습니다.</p>

<h3>목차 구성</h3>
<ul>
  <li><strong>Chapter 1:</strong> 고주파 리프팅의 작용 기전 및 분자생물학적 콜라겐 합성 유도 메커니즘</li>
  <li><strong>Chapter 2:</strong> 임상 팁 종류별 에너지 깊이와 안면 해부학적 구조(SMAS층 등) 매핑</li>
  <li><strong>Chapter 3:</strong> 100례 환자 피드백 분석을 통한 통증 경감 및 시술 만족도 향상 프로토콜</li>
</ul>
HTML,

    'demo-material-protocol-guide' => <<<HTML
<p class="content-callout"><strong>[시연용 장비 안전 매뉴얼]</strong> 본 매뉴얼은 병원 내 의료장비 일일 점검 워크플로우를 보여주기 위한 시연용 문서입니다. 실제 장비 문제 발생 시에는 반드시 제조사 공인 서비스팀의 지원을 받으시기 바랍니다.</p>

<figure>
  <img src="/wp-content/themes/derma-vault/assets/images/content/device-spec-diagram.jpg" alt="의료장비 콘솔 및 핸드피스 점검 다이어그램" width="1280" height="720" loading="lazy">
  <figcaption>의료장비 콘솔 및 센서 부위 일일 점검 다이어그램 (시연 예시)</figcaption>
</figure>

<h2>장비 시술 전 5분 일일 점검 체크리스트</h2>
<p>안정적인 시술 에너지 출력과 환자의 안전을 위해 매일 아침 진료 개시 전 원내 담당자가 확인해야 할 핵심 점검 항목입니다.</p>

<table>
  <thead>
    <tr>
      <th style="width:15%;">순번</th>
      <th style="width:35%;">점검 부위</th>
      <th style="width:50%;">정상 기준 및 조치 사항</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>Step 1</strong></td>
      <td>냉각수 수위 (Coolant)</td>
      <td>게이지 Max 선 기준 80% 이상 유지 확인. 부족 시 전용 증류수 보충</td>
    </tr>
    <tr>
      <td><strong>Step 2</strong></td>
      <td>핸드피스 팁 결합부</td>
      <td>팁 결합 시 딸깍 소리와 함께 록(Lock) 링 체결 확인 및 이물질 제거</td>
    </tr>
    <tr>
      <td><strong>Step 3</strong></td>
      <td>광학 렌즈 청결 상태</td>
      <td>무수 에탄올과 렌즈 전용 와이퍼로 렌즈 표면 먼지 및 젤 잔여물 세척</td>
    </tr>
    <tr>
      <td><strong>Step 4</strong></td>
      <td>비상 정지 스위치 (E-Stop)</td>
      <td>비상 정지 버튼을 눌렀을 때 즉시 전원 차단 경고가 뜨는지 주 1회 점검</td>
    </tr>
    <tr>
      <td><strong>Step 5</strong></td>
      <td>테스트 샷 캘리브레이션</td>
      <td>테스트 블록에 3회 발진 후 화면상 실측 에너지가 허용 오차(±3%) 이내인지 확인</td>
    </tr>
  </tbody>
</table>

<div class="content-callout is-warning">
  <strong>에러 코드 발생 시 긴급 조치 요령</strong><br>
  화면에 Error Code [E-201: 과열 경고] 또는 [E-304: 접지 불량]이 표시되면 강제로 리셋하지 마시고 메인 전원 스위치를 끈 뒤 10분간 자연 냉각 후 재부팅하십시오. 동일 오류 반복 시 서비스 핫라인으로 즉시 접수해 주십시오.
</div>
HTML,

    'demo-material-product-a' => <<<HTML
<p class="content-callout"><strong>[시연용 가상 제품 카탈로그]</strong> 리프트프로 장비의 하드웨어 스펙과 구성품을 소개하는 시연용 안내서입니다.</p>

<h2>제품 구성 및 보관 규격</h2>
<p>리프트프로 본체 콘솔, 인체공학적 스마트 핸드피스 2종, 풋스위치, 전원 케이블 및 기본 팁 키트 세트의 표준 규격과 환경 조건을 안내합니다.</p>

<ul>
  <li><strong>보관 온도:</strong> 10°C ~ 30°C (직사광선이 닿지 않는 건냉한 실내)</li>
  <li><strong>권장 습도:</strong> 상대습도 30% ~ 75% (결로 현상 방지)</li>
  <li><strong>정격 전압:</strong> AC 220V, 50/60Hz, 최대 소비 전력 800VA</li>
</ul>
HTML,

    'demo-material-product-b' => <<<HTML
<p class="content-callout"><strong>[시연용 원내 시술 준비 가이드]</strong> 피코라인 시술실 입실 전후 간호 및 어시스트팀을 위한 준비 흐름도 시연용 자료입니다.</p>

<figure>
  <img src="/wp-content/themes/derma-vault/assets/images/content/device-spec-diagram.jpg" alt="피코라인 시술 준비 체크리스트 다이어그램" width="1280" height="720" loading="lazy">
  <figcaption>피코라인 핸드피스 세팅 및 시술실 준비 다이어그램 (시연 예시)</figcaption>
</figure>

<h2>시술실 입실 전 준비 단계</h2>
<div class="step-box">
  <div class="step-num">1</div>
  <div class="step-content">
    <h4>환자 피부 클렌징 및 마취 크림 정량 도포</h4>
    <p>포인트 메이크업 및 피지 잔여물을 완벽히 세안한 후 국소 마취 크림을 30~40분간 랩핑 밀봉 도포합니다.</p>
  </div>
</div>
<div class="step-box">
  <div class="step-num">2</div>
  <div class="step-content">
    <h4>보안경 및 환자 안구 보호구 착용 확인</h4>
    <p>피코 파장(532nm/1064nm) 차단 전용 보안경을 시술 의사, 어시스트, 환자 전원이 필수 착용합니다.</p>
  </div>
</div>
<div class="step-box">
  <div class="step-num">3</div>
  <div class="step-content">
    <h4>석션 배기 장치 및 쿨링 디바이스 사전 가동</h4>
    <p>피부 표면 냉각기 노즐을 결합하고 흡입 배기 장치 필터 상태를 점검하여 쾌적한 시술 환경을 유지합니다.</p>
  </div>
</div>
HTML,

    // Notices
    'demo-notice-important' => <<<HTML
<p class="content-callout"><strong>[시연용 보안 정책 안내]</strong> Derma Vault는 거래처 의료진 전용 폐쇄형 아카이브로서, 소중한 임상 학술 자료와 제품 심의본을 안전하게 보호하기 위한 철저한 보안 통제를 시행하고 있습니다.</p>

<figure>
  <img src="/wp-content/themes/derma-vault/assets/images/content/notice-security-guide.jpg" alt="Derma Vault 디지털 보안 및 지적재산권 보호 체계" width="1280" height="720" loading="eager">
  <figcaption>Derma Vault 의료진 데이터 보호 및 디지털 워터마크 보안 체계 (시연 인포그래픽)</figcaption>
</figure>

<h2>4대 핵심 보안 원칙</h2>
<div class="step-box">
  <div class="step-num">1</div>
  <div class="step-content">
    <h4>동적 실시간 워터마크 (Dynamic Watermarking)</h4>
    <p>PDF 문서 및 이미지 자료 열람 시 로그인하신 원장님의 성함, 소속 병원명, 열람 일시 및 IP 주소가 뷰어 상에 반투명 워터마크로 동적 합성됩니다.</p>
  </div>
</div>
<div class="step-box">
  <div class="step-num">2</div>
  <div class="step-content">
    <h4>화면 캡처 및 비디오 녹화 방지 기술</h4>
    <p>무단 화면 캡처 시 화면이 블러 처리되거나 워터마크가 강조 표시되며, 외부 화면 공유 프로그램 및 녹화 툴 사용을 제한합니다.</p>
  </div>
</div>
<div class="step-box">
  <div class="step-num">3</div>
  <div class="step-content">
    <h4>단일 세션 동시 접속 제한</h4>
    <p>1인 1계정 원칙에 따라 타 기기에서 새로운 로그인이 발생할 경우 기존 세션은 즉시 보안 로그아웃 처리됩니다.</p>
  </div>
</div>
<div class="step-box">
  <div class="step-num">4</div>
  <div class="step-content">
    <h4>다운로드 및 접근 감사 로그(Audit Log)</h4>
    <p>보호 자료 열람 및 다운로드 시 파일 식별 번호와 요청 시간, IP 정보가 암호화 로그로 기록되어 지적재산권 침해 발생 시 추적 근거로 활용됩니다.</p>
  </div>
</div>

<div class="content-callout is-warning">
  <strong>위반 시 민·형사상 법적 조치 안내</strong><br>
  자료실의 학술 자료 및 심의본을 외부에 무단 유출하거나 인터넷 커뮤니티, SNS 등에 무단 게시할 경우 저작권법 및 부정경쟁방지법에 따라 즉시 회원 자격이 박탈되며 법적 손해배상 청구 대상이 될 수 있습니다.
</div>
HTML,

    'demo-notice-membership' => <<<HTML
<p class="content-callout"><strong>[시연용 가입 심사 안내]</strong> Derma Vault는 비의료인 및 일반 대중의 무단 접근을 차단하기 위해 엄격한 서류 검증 절차를 거칩니다.</p>

<h2>회원 승인 4단계 프로세스</h2>
<table>
  <thead>
    <tr>
      <th style="width:20%;">단계</th>
      <th style="width:35%;">진행 내용</th>
      <th style="width:45%;">소요 시간 및 안내</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>Step 1</strong></td>
      <td>회원가입 신청서 작성</td>
      <td>기본 계정 정보 및 병의원 정보 입력 (즉시 완료)</td>
    </tr>
    <tr>
      <td><strong>Step 2</strong></td>
      <td>자격 증빙 서류 제출</td>
      <td>의사 면허증 사본 또는 병의원 사업자등록증 첨부</td>
    </tr>
    <tr>
      <td><strong>Step 3</strong></td>
      <td>운영팀 자격 검토 및 심사</td>
      <td>심평원 요양기관 정보 대조 및 거래처 등록 여부 확인 (1~2영업일)</td>
    </tr>
    <tr>
      <td><strong>Step 4</strong></td>
      <td>승인 완료 및 정회원 권한 부여</td>
      <td>승인 완료 알림톡/문자 발송 즉시 모든 보호 자료 열람 가능</td>
    </tr>
  </tbody>
</table>

<h3>빠른 승인을 위한 팁</h3>
<ul>
  <li>면허증 또는 사업자등록증 촬영본의 글자가 흐릿하지 않도록 고화질 원본을 업로드해 주세요.</li>
  <li>가입 시 기재하신 병원명 및 원장님 성명이 제출 서류와 일치해야 보완 요청 없이 즉시 승인됩니다.</li>
  <li>긴급히 학술 자료 열람이 필요하신 신규 개원의께서는 운영팀 메일(cs@example.invalid)로 문의 주시면 패스트트랙 심사를 진행해 드립니다.</li>
</ul>
HTML,

    'demo-notice-ad-review' => <<<HTML
<p class="content-callout"><strong>[의료기기 광고 사전심의 준수 공지]</strong> 병원 브랜딩 및 환자 상담용으로 배포되는 모든 브로슈어, 포스터, 영상물은 의료기기 광고 자율심의기구의 사전 심의를 통과한 원본 규격을 준수해야 합니다.</p>

<h2>임의 변경 금지 가이드라인</h2>
<p>의료기기법 제24조 및 의료법 제56조에 따라 사전 심의를 득한 광고물에서 문구를 임의 수정하거나 효능을 과장하는 표현을 추가할 경우 행정처분의 대상이 될 수 있습니다.</p>

<h3>주요 금지 사례</h3>
<ul>
  <li><strong>금지 1:</strong> '부작용 전혀 없음', '영구적 유지', '100% 효과' 등 과장·절대적 표현의 임의 추가</li>
  <li><strong>금지 2:</strong> 심의 번호 마크 및 필수 부작용 경고 문구를 삭제하고 출력하는 행위</li>
  <li><strong>금지 3:</strong> 제공된 시술 전후(Before & After) 이미지의 채도, 밝기, 윤곽을 보정하는 행위</li>
</ul>

<div class="content-callout is-info">
  <strong>병원 로고 삽입 안내</strong><br>
  병원 상호명 및 연락처는 하단 '지정 날인 영역'에 한해 추가하실 수 있으며, 본문 텍스트 레이아웃을 변형하지 않는 범위 내에서만 허용됩니다.
</div>
HTML,

    'demo-notice-maintenance' => <<<HTML
<p class="content-callout"><strong>[시연용 서버 점검 안내]</strong> 시스템 안정성 제고 및 보안 패치 적용을 위한 정기 점검 시나리오 예시입니다.</p>

<h2>시스템 정기 보안 점검 안내</h2>
<p>더욱 쾌적하고 안전한 서비스 환경을 제공해 드리기 위해 데이터베이스 인덱스 최적화 및 뷰어 스트리밍 보안 모듈 업데이트 작업을 진행할 예정입니다.</p>

<ul>
  <li><strong>점검 일시:</strong> 매월 둘째 주 화요일 새벽 02:00 ~ 05:00 (약 3시간 예정)</li>
  <li><strong>영향 범위:</strong> 점검 시간 중 영상 스트리밍 및 파일 다운로드 일시 중단</li>
  <li><strong>비상 대기:</strong> 비상 문의는 긴급 핫라인 지원팀을 통해 지원됩니다.</li>
</ul>
HTML,

    'demo-notice-webinar-pipeline' => <<<HTML
<p class="content-callout"><strong>[웨비나 이용 프로세스 안내]</strong> 사전등록부터 실시간 세미나 참석, 그리고 온디맨드 VOD 복습까지 이어지는 원스톱 학술 파이프라인을 소개합니다.</p>

<h2>3단계 웨비나 참여 흐름</h2>
<div class="step-box">
  <div class="step-num">1</div>
  <div class="step-content">
    <h4>STEP 1. 사전등록 (RSVP)</h4>
    <p>[세미나 일정] 메뉴에서 관심 있는 세미나를 선택하고 '내 세미나로 등록' 또는 '사전등록'을 클릭합니다. 등록 완료 시 캘린더에 하이라이트 표시됩니다.</p>
  </div>
</div>
<div class="step-box">
  <div class="step-num">2</div>
  <div class="step-content">
    <h4>STEP 2. 라이브 스트리밍 참여</h4>
    <p>행사 당일 발송된 프라이빗 접속 링크를 통해 실시간 세미나에 참여하고 연자에게 실시간 Q&A 질문을 남기실 수 있습니다.</p>
  </div>
</div>
<div class="step-box">
  <div class="step-num">3</div>
  <div class="step-content">
    <h4>STEP 3. 온디맨드 VOD & 자료 열람</h4>
    <p>라이브 종료 후 7영업일 이내에 [영상 아카이브]에 VOD로 등록되며, 연자 승인 강의 슬라이드는 [자료 라이브러리]에서 언제든 다시 열람하실 수 있습니다.</p>
  </div>
</div>
HTML,
];

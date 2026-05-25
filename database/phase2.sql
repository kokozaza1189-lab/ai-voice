-- ============================================================
--  HyperShorts — Phase 2 Schema Update
--  Run: import ผ่าน phpMyAdmin → ai-voice → SQL tab
-- ============================================================

SET NAMES utf8mb4;

-- projects: เพิ่ม Phase 2 columns
ALTER TABLE `projects`
  ADD COLUMN `format`       ENUM('tiktok','youtube','square') DEFAULT 'tiktok' AFTER `status`,
  ADD COLUMN `voice_id`     VARCHAR(100) DEFAULT 'saowanee' AFTER `format`,
  ADD COLUMN `duration_sec` INT DEFAULT NULL AFTER `voice_id`;

-- video_jobs: เพิ่ม step tracking
ALTER TABLE `video_jobs`
  ADD COLUMN `tts_done`      TINYINT(1) DEFAULT 0 AFTER `progress`,
  ADD COLUMN `subtitle_done` TINYINT(1) DEFAULT 0 AFTER `tts_done`,
  ADD COLUMN `render_done`   TINYINT(1) DEFAULT 0 AFTER `subtitle_done`;

-- Demo Projects
INSERT IGNORE INTO `projects` (`id`,`tenant_id`,`created_by`,`title`,`status`,`format`,`voice_id`) VALUES
  ('proj-001','11111111-1111-1111-1111-111111111111','22222222-2222-2222-2222-222222222222','รีวิวกาแฟ Arabica Premium','completed','tiktok','saowanee'),
  ('proj-002','11111111-1111-1111-1111-111111111111','22222222-2222-2222-2222-222222222222','เคล็ดลับออมเงิน 5 ข้อ','processing','tiktok','num-man'),
  ('proj-003','11111111-1111-1111-1111-111111111111','22222222-2222-2222-2222-222222222222','สอนทำพาสต้า 5 นาที','draft','youtube','saowanee');

-- Demo Scripts
INSERT IGNORE INTO `scripts` (`id`,`project_id`,`tenant_id`,`content`,`language`) VALUES
  ('scr-001','proj-001','11111111-1111-1111-1111-111111111111',
   'กาแฟ Arabica จากดอยสูง รสชาติกลมกล่อม หอมอ่อนๆ เหมาะกับทุกมื้อเช้า ลองดูแล้วจะติดใจ!','th'),
  ('scr-002','proj-002','11111111-1111-1111-1111-111111111111',
   '5 เคล็ดลับออมเงินที่ใครก็ทำได้ เริ่มต้นจาก 100 บาทต่อวัน แค่นี้ก็เปลี่ยนชีวิตได้แล้ว','th');

-- Demo Video Jobs
INSERT IGNORE INTO `video_jobs` (`id`,`project_id`,`tenant_id`,`status`,`progress`,`tts_done`,`subtitle_done`,`render_done`) VALUES
  ('job-001','proj-001','11111111-1111-1111-1111-111111111111','done',100,1,1,1),
  ('job-002','proj-002','11111111-1111-1111-1111-111111111111','subtitling',55,1,0,0);

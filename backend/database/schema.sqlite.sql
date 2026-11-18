PRAGMA foreign_keys = ON;

-- 用户
CREATE TABLE IF NOT EXISTS "user" (
  "username" TEXT NOT NULL PRIMARY KEY,
  "password" TEXT NOT NULL,
  "name" TEXT NOT NULL,
  "email" TEXT NOT NULL,
  "jointime" TEXT NOT NULL,
  "info" TEXT DEFAULT NULL,
  "headimage" TEXT DEFAULT NULL,
  "backimage" TEXT DEFAULT NULL,
  "sex" TEXT DEFAULT NULL,
  "species" TEXT DEFAULT NULL
);

-- 用户活跃时间（通知/动态的已读游标）
CREATE TABLE IF NOT EXISTS "user_active" (
  "username" TEXT NOT NULL PRIMARY KEY,
  "noticetime" TEXT NOT NULL,
  "trendstime" TEXT NOT NULL,
  "mediatime" TEXT NOT NULL
);

-- 作品
CREATE TABLE IF NOT EXISTS "gallery" (
  "id" TEXT NOT NULL PRIMARY KEY,
  "username" TEXT NOT NULL,
  "filename" TEXT NOT NULL,
  "title" TEXT NOT NULL,
  "info" TEXT DEFAULT NULL,
  "grading" INTEGER NOT NULL DEFAULT 0,
  "audit" INTEGER NOT NULL DEFAULT 0,
  "time" TEXT NOT NULL
);

-- 作品评论
CREATE TABLE IF NOT EXISTS "gallery_comment" (
  "id" TEXT NOT NULL PRIMARY KEY,
  "galleryid" TEXT NOT NULL,
  "username" TEXT NOT NULL,
  "content" TEXT NOT NULL,
  "time" TEXT NOT NULL
);

-- 作品/评论爪印
CREATE TABLE IF NOT EXISTS "gallery_paw" (
  "id" INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,
  "username" TEXT NOT NULL,
  "galleryid" TEXT NOT NULL,
  "commentid" TEXT DEFAULT NULL,
  "time" TEXT NOT NULL
);

-- 作品收藏
CREATE TABLE IF NOT EXISTS "gallery_star" (
  "id" INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,
  "username" TEXT NOT NULL,
  "galleryid" TEXT NOT NULL,
  "time" TEXT NOT NULL
);

-- 标签
CREATE TABLE IF NOT EXISTS "tag" (
  "id" TEXT NOT NULL PRIMARY KEY,
  "tag" TEXT NOT NULL,
  "type" TEXT NOT NULL,
  "info" TEXT DEFAULT NULL,
  "time" TEXT NOT NULL
);

-- 标签与作品的关联
CREATE TABLE IF NOT EXISTS "tag_gallery" (
  "id" INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,
  "tagid" TEXT NOT NULL,
  "galleryid" TEXT NOT NULL
);

-- 用户关注
CREATE TABLE IF NOT EXISTS "user_watch" (
  "id" INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,
  "username" TEXT NOT NULL,
  "watcher" TEXT NOT NULL,
  "time" TEXT NOT NULL
);

-- 留言板
CREATE TABLE IF NOT EXISTS "board" (
  "id" INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,
  "username" TEXT NOT NULL,
  "content" TEXT NOT NULL,
  "time" TEXT NOT NULL
);

-- 索引
CREATE UNIQUE INDEX IF NOT EXISTS "tag_tag_unique" ON "tag" ("tag");
CREATE INDEX IF NOT EXISTS "user_email_index" ON "user" ("email");
CREATE INDEX IF NOT EXISTS "gallery_username_time_index" ON "gallery" ("username", "time");
CREATE INDEX IF NOT EXISTS "gallery_audit_grading_time_index" ON "gallery" ("audit", "grading", "time");
CREATE INDEX IF NOT EXISTS "gallery_comment_galleryid_time_index" ON "gallery_comment" ("galleryid", "time");
CREATE INDEX IF NOT EXISTS "gallery_comment_username_index" ON "gallery_comment" ("username");
CREATE INDEX IF NOT EXISTS "gallery_paw_galleryid_commentid_index" ON "gallery_paw" ("galleryid", "commentid");
CREATE INDEX IF NOT EXISTS "gallery_paw_username_index" ON "gallery_paw" ("username");
CREATE INDEX IF NOT EXISTS "gallery_star_galleryid_index" ON "gallery_star" ("galleryid");
CREATE INDEX IF NOT EXISTS "gallery_star_username_time_index" ON "gallery_star" ("username", "time");
CREATE INDEX IF NOT EXISTS "tag_gallery_tagid_index" ON "tag_gallery" ("tagid");
CREATE INDEX IF NOT EXISTS "tag_gallery_galleryid_index" ON "tag_gallery" ("galleryid");
CREATE INDEX IF NOT EXISTS "user_watch_username_index" ON "user_watch" ("username");
CREATE INDEX IF NOT EXISTS "user_watch_watcher_index" ON "user_watch" ("watcher");
CREATE INDEX IF NOT EXISTS "board_time_index" ON "board" ("time");

PRAGMA user_version = 1;

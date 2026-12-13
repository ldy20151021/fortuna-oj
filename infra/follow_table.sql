-- Follow: 单向关注关系表（#200）
-- follower 关注了 followee；复合主键防重复，followee 索引便于查粉丝。
CREATE TABLE IF NOT EXISTS `Follow` (
  `follower`   int NOT NULL,
  `followee`  int NOT NULL,
  `createTime` datetime NOT NULL,
  PRIMARY KEY (`follower`, `followee`),
  KEY `followee` (`followee`),
  KEY `createTime` (`createTime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

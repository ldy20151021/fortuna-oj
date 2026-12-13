-- FriendGroup / FriendGroupMember: 好友分组（#207）
-- owner 为分组所属用户；member 为分组成员。无外键，沿用 Follow 表的轻量约定。
CREATE TABLE IF NOT EXISTS `FriendGroup` (
  `fid`        int NOT NULL AUTO_INCREMENT,
  `owner`      int NOT NULL,
  `name`       varchar(64) NOT NULL,
  `createTime` datetime NOT NULL,
  PRIMARY KEY (`fid`),
  KEY `owner` (`owner`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `FriendGroupMember` (
  `fid`        int NOT NULL,
  `member`     int NOT NULL,
  `createTime` datetime NOT NULL,
  PRIMARY KEY (`fid`, `member`),
  KEY `member` (`member`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

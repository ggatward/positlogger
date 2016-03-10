-- phpMyAdmin SQL Dump
-- version 3.5.7
-- http://www.phpmyadmin.net
--
-- Host: localhost
-- Generation Time: Mar 24, 2013 at 12:49 PM
-- Server version: 5.1.67
-- PHP Version: 5.3.3

SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8 */;

--
-- Database: `POSITLOGGER`
--

-- --------------------------------------------------------

--
-- Table structure for table `siteusers`
--

DROP TABLE IF EXISTS `siteusers`;
CREATE TABLE IF NOT EXISTS `siteusers` (
  `userid` int(4) NOT NULL AUTO_INCREMENT,
  `username` varchar(16) NOT NULL,
  `sitepass` varchar(24) NOT NULL,
  `email` varchar(64) NOT NULL,
  `emconfirmed` int(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`userid`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=3 ;

-- --------------------------------------------------------

--
-- Table structure for table `spotdata`
--

DROP TABLE IF EXISTS `spotdata`;
CREATE TABLE IF NOT EXISTS `spotdata` (
  `mid` varchar(16) NOT NULL,
  `mname` varchar(64) NOT NULL,
  `type` varchar(16) NOT NULL,
  `lat` varchar(16) NOT NULL,
  `lon` varchar(16) NOT NULL,
  `alt` varchar(8) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `showcustom` varchar(1) DEFAULT NULL,
  `hidden` varchar(1) NOT NULL,
  `message` varchar(256) NOT NULL
  `aprstx` int(1) NOT NULL DEFAULT '0'
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `spotusers`
--

DROP TABLE IF EXISTS `spotusers`;
CREATE TABLE IF NOT EXISTS `spotusers` (
  `esn` varchar(16) NOT NULL,
  `userid` int(4) NOT NULL,
  `sharecode` varchar(64) NOT NULL COMMENT 'SPOT Feed ID',
  `feedpwd` varchar(32) NOT NULL COMMENT 'Password of SPOT Feed if set as PRIVATE',
  `authcode` varchar(4) NOT NULL,
  `spotname` varchar(20) DEFAULT NULL COMMENT 'Name of SPOT',
  `aprscall` varchar(11) DEFAULT NULL COMMENT 'Plain text name of SPOT',
  `aprstype` set('POS','OBJ') NOT NULL DEFAULT 'POS',
  `aprssymtk` varchar(2) NOT NULL COMMENT 'APRS Symbol for TRACK messages',
  `aprssymok` varchar(2) NOT NULL COMMENT 'APRS Symbol for OK messages',
  `spottype` varchar(1) NOT NULL DEFAULT 'U' COMMENT 'Type of SPOT output. U=Unverified, 0=No Output, 1=APRS, 2=Aviation',
  `groupname` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`esn`),
  UNIQUE KEY `esn` (`esn`),
  UNIQUE KEY `aprscall` (`aprscall`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


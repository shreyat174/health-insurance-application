-- Database: `insurancedb`
-- Import this file in phpMyAdmin

-- Applicant accounts (password is stored as a hash)
CREATE TABLE `applicants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(10) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_on` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Health insurance applications (one per applicant)
CREATE TABLE `applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `applicant_id` int(11) NOT NULL,
  `name` varchar(60) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(10) NOT NULL,
  `dob` date NOT NULL,
  `gender` varchar(10) NOT NULL,
  `address` varchar(200) NOT NULL,
  `city` varchar(50) NOT NULL,
  `state` varchar(50) NOT NULL,
  `pincode` varchar(6) NOT NULL,
  `photo` varchar(200) NOT NULL,
  `id_proof` varchar(200) NOT NULL,
  `plan_type` varchar(20) NOT NULL,
  `sum_insured` varchar(20) NOT NULL,
  `policy_term` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `addons` varchar(200) DEFAULT NULL,
  `height` int(11) NOT NULL,
  `weight` int(11) NOT NULL,
  `pre_existing` varchar(3) NOT NULL,
  `pre_existing_details` varchar(300) DEFAULT NULL,
  `medication` varchar(3) NOT NULL,
  `medication_details` varchar(300) DEFAULT NULL,
  `hospitalised` varchar(3) NOT NULL,
  `hospitalised_details` varchar(300) DEFAULT NULL,
  `surgery` varchar(3) NOT NULL,
  `surgery_details` varchar(300) DEFAULT NULL,
  `tobacco` varchar(3) NOT NULL,
  `tobacco_frequency` varchar(30) DEFAULT NULL,
  `alcohol` varchar(3) NOT NULL,
  `alcohol_frequency` varchar(30) DEFAULT NULL,
  `nominee_name` varchar(60) NOT NULL,
  `nominee_relation` varchar(20) NOT NULL,
  `nominee_dob` date NOT NULL,
  `nominee_phone` varchar(10) NOT NULL,
  `nominee_email` varchar(100) DEFAULT NULL,
  `appointee_name` varchar(60) DEFAULT NULL,
  `appointee_relation` varchar(20) DEFAULT NULL,
  `signature` varchar(60) NOT NULL,
  `declared_on` date NOT NULL,
  `applied_on` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Family members covered under a Family plan
CREATE TABLE `dependents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `application_id` int(11) NOT NULL,
  `name` varchar(60) NOT NULL,
  `relationship` varchar(20) NOT NULL,
  `dob` date NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

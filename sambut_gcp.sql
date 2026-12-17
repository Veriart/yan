-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Aug 24, 2026 at 10:47 AM
-- Server version: 8.0.30
-- PHP Version: 8.4.23

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sambut_gcp`
--

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `role` varchar(20) DEFAULT 'admin',
  `classroom` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `name`, `role`, `classroom`, `created_at`) VALUES
(1, 'admin', '$2y$12$aQeiQq02PeJ2VwPS4hW5wezZ28RfE532o4Jc7B1kESbXVD4SOasM2', NULL, 'admin', NULL, '2026-08-06 10:43:31'),
(2, 'xpplg1', '$2y$12$X/.N0ZLnd2UbbKbriZUpy.MU1QfZI71NDibDI.V0zbv.NfjrqVV/O', 'I Gusti Agung Kuswibawa, S. Kom', 'walikelas', 'X PPLG 1', '2026-08-15 07:31:22'),
(3, 'xhospy3', '$2y$12$tB7oTs1CaXoYPrqrnGZ4DOshZ3ABYnz3w4ccGG7tV/tZPmXR/5h7u', 'Ony Dina Maharani,M.Pd', 'walikelas', 'X HOSPITALITY 3', '2026-08-18 08:25:08'),
(4, 'xpplg2', '$2y$12$.OfwHv0cnfg9bPGmDqb1nuBT13ZyX.mCUNsykC4ntSDyj4Lf9.sSy', 'Hafidz Azam Bishddqi', 'walikelas', 'X PPLG 2', '2026-08-18 08:26:01'),
(5, 'xhospy2', '$2y$12$7JkXjXIdUvlzW1e1/T12B.YCjD1.xbivGyZjVh/omMlipZaZp55Oe', 'Fainy Muchfida', 'walikelas', 'X HOSPITALITY 2', '2026-08-18 08:27:24'),
(6, 'xhospy1', '$2y$12$cMKXGPS1NqJI6EeLXE/wQ.3Pz1.AmeqbeRmbiHr.pmqor7BFLFsmq', 'Ardhani Giantnada, S.Pd', 'walikelas', 'X HOSPITALITY 1', '2026-08-18 08:27:51'),
(7, 'xdkv2', '$2y$12$q.FhjlKlFT4ZLPt4XHe/uu6JEwyw9PVQ0H0/b0DsWImGMWuf0A/Qm', 'Emir Aziz Maulana, S.Pd', 'walikelas', 'X DKV 2', '2026-08-18 08:28:46'),
(8, 'xdkv1', '$2y$12$zBPV7mpuskVBUVEYOI6f/OGqXtE1DyEUIg5.4/.7dgSJWp5GWRKsy', 'Sarah Ashiyanti, S.S', 'walikelas', 'X DKV 1', '2026-08-18 08:29:07'),
(9, 'xakt', '$2y$12$IkuoGPk9SWRkv4wFNTY00uJ1lcxhVXXhOraHG0kptyHIQ4VlgR4wa', 'Zhafirah Damayanti, S.Pd', 'walikelas', 'X AKUNTANSI', '2026-08-18 08:29:29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

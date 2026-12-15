-- IMPORT POLIS ASURANSI 2026 (TiDB-safe: tanpa correlated JSON_ARRAYAGG)

INSERT INTO polis_asuransi (armada_id,parent_id,is_active_version,status_polis,aset_type,aset_id,jenis_asuransi_id,perusahaan_asuransi_id,agen_asuransi_id,no_polis,nilai_pertanggungan,nilai_premi,berlaku_on,berlaku_off,share_sejenis,shared_armada_ids,keterangan,created_at,updated_at)
SELECT a.id,NULL,1,'aktif','crane',a.id,ja.id,pa.id,NULL,s.np,s.v,s.pr,s.d1,s.d2,s.sf,JSON_ARRAY(),s.ket,NOW(),NOW()
FROM (
SELECT 'ZH 10-01' AS k,0 AS sf,'CPM' AS j,'PT. Asuransi Wahana Tata' AS p,'098.4050.302.2026.000047.00' AS np,3200000000 AS v,27200000 AS pr,'2026-01-29' AS d1,'2027-01-29' AS d2,'Rate 0.85%' AS ket
UNION ALL SELECT 'BL 56',1,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000146.00',2400000000,20400000,'2026-03-04','2027-03-04','Rate 0.85% (QS 027293)'
UNION ALL SELECT 'K 48',1,'CPM','PT. Asuransi Umum Mega','098.1050.302.2026.000115.01',22750000000,193375000,'2026-04-01','2027-04-01','Rate 0.85% (QS 189020)'
UNION ALL SELECT 'K 36',0,'CPM','PT. Malacca Trust Wuwungan Insurance Tbk','1010150226000102',50000000,350000,'2026-03-07','2027-03-07','Mata uang: JPY 50,000,000 | Rate 0.70%'
UNION ALL SELECT 'SAT-01',0,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000150.00',11000000000,93500000,'2026-03-01','2027-03-01','Rate 0.85% (QS 027288)'
UNION ALL SELECT 'K 58',1,'CPM','PT. Asuransi Umum Mega','098.4050.302.2026.000140.00',17800000000,151740000,'2026-03-06','2027-03-06','Rate 0.85% (QS 034552)'
UNION ALL SELECT 'MTC 10-04 / L 8129 UUD',0,'CPM','PT. Asuransi Umum Mega',NULL,1500000000,12750000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'BL 71',1,'CPM','PT. Asuransi Umum Mega','098.4050.302.2026.000179.01',8100000000,68850000,'2026-04-30','2027-04-30','Rate 0.85% (QS 037830)'
UNION ALL SELECT 'SY 10-01',0,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000187.00',5000000000,42500000,'2026-04-18','2027-04-18','Rate 0.85% (QS 037280) | Leasing Mitsubishi HC Capital'
UNION ALL SELECT 'BL 19',0,'CPM','PT. Asuransi Umum Mega',NULL,1200000000,10200000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'BL 38',0,'CPM','PT. Asuransi Umum Mega',NULL,1200000000,10200000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'BL 39',0,'CPM','PT. Asuransi Umum Mega',NULL,1200000000,10200000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'ZH 10-02',0,'CPM','PT. Asuransi Umum Mega',NULL,3200000000,27200000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'K 10',0,'CPM','PT. Asuransi Wahana Tata',NULL,3050000000,16775000,NULL,NULL,'Rate 0.55% | TOTAL LOSS ONLY (Menunggu polis 2026)'
UNION ALL SELECT 'T 37',0,'CPM','PT. Asuransi Wahana Tata',NULL,2550000000,14025000,NULL,NULL,'Rate 0.55% | TOTAL LOSS ONLY (Menunggu polis 2026)'
UNION ALL SELECT 'T 26',0,'CPM','PT. Asuransi Wahana Tata',NULL,2550000000,14025000,NULL,NULL,'Rate 0.55% | TOTAL LOSS ONLY (Menunggu polis 2026)'
UNION ALL SELECT 'K 19',0,'CPM','PT. Asuransi Wahana Tata',NULL,2550000000,14025000,NULL,NULL,'Rate 0.55% | TOTAL LOSS ONLY (Menunggu polis 2026)'
UNION ALL SELECT 'T 29',0,'CPM','PT. Asuransi Wahana Tata',NULL,3050000000,16775000,NULL,NULL,'Rate 0.55% | TOTAL LOSS ONLY (Menunggu polis 2026)'
UNION ALL SELECT 'T 18',0,'CPM','PT. Asuransi Wahana Tata',NULL,3050000000,16775000,NULL,NULL,'Rate 0.55% | TOTAL LOSS ONLY (Menunggu polis 2026)'
UNION ALL SELECT 'T 17',0,'CPM','PT. Asuransi Wahana Tata',NULL,3800000000,20900000,NULL,NULL,'Rate 0.55% | TOTAL LOSS ONLY (Menunggu polis 2026)'
UNION ALL SELECT 'T 30',0,'CPM','PT. Asuransi Wahana Tata',NULL,2550000000,14025000,NULL,NULL,'Rate 0.55% | TOTAL LOSS ONLY (Menunggu polis 2026)'
UNION ALL SELECT 'K 13',0,'CPM','PT. Asuransi Wahana Tata',NULL,4600000000,39100000,NULL,NULL,'Rate 0.85% (Menunggu polis 2026)'
UNION ALL SELECT 'T 23',1,'CPM','PT. Asuransi Wahana Tata','098.1050.302.2026.000170.00',10150000000,86275000,'2026-06-10','2027-06-10','Rate 0.85% (QS 318.502.2.0626.015661)'
UNION ALL SELECT 'T 22',0,'CPM','PT. Asuransi Wahana Tata',NULL,3800000000,32300000,NULL,NULL,'Rate 0.85% (Menunggu polis 2026)'
UNION ALL SELECT 'K 08',0,'CPM','PT. Asuransi Wahana Tata',NULL,2550000000,21675000,NULL,NULL,'Rate 0.85% (Menunggu polis 2026)'
UNION ALL SELECT 'T 19',0,'CPM','PT. Asuransi Wahana Tata',NULL,2550000000,14025000,NULL,NULL,'Rate 0.55% | TOTAL LOSS ONLY (Menunggu polis 2026)'
UNION ALL SELECT 'MTC 10-05 / L 8128 UUD',0,'CPM','PT. Asuransi Umum Mega',NULL,1500000000,12750000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'MTC 15-01 / L 8258 UUD',0,'CPM','PT. Asuransi Umum Mega',NULL,2000000000,17000000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'XP 03',1,'CPM','PT. Malacca Trust Wuwungan Insurance Tbk','100805072600034',2100000000,14700000,'2026-07-02','2027-07-02','Rate 0.70% (QSC 246742)'
UNION ALL SELECT 'XP 01',0,'CPM','PT. Asuransi Umum Mega',NULL,1050000000,8925000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'XP 02',0,'CPM','PT. Asuransi Umum Mega',NULL,1050000000,8925000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'L 32',0,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000325.00',8000000000,68000000,'2026-06-24','2027-06-24','Rate 0.85% (QS 318.502.2.0626.012586)'
UNION ALL SELECT 'KO 05',0,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000348.00',14000000000,119000000,'2026-06-24','2027-06-24','Rate 0.85% (QS 318.502.2.0626.013345)'
UNION ALL SELECT 'BL 72',0,'CPM','PT. Asuransi Wahana Tata',NULL,3000000000,25500000,NULL,NULL,'Rate 0.85% (Menunggu polis 2026)'
UNION ALL SELECT 'BL 23',0,'CPM','PT. Asuransi Umum Mega','IP.04.02.26.000611',1350000000,11475000,'2026-10-14','2027-10-14','Rate 0.85% (QS 318.502.2.0626.014665)'
) s JOIN armada a ON a.kode=s.k COLLATE utf8mb4_unicode_ci JOIN jenis_asuransi ja ON ja.kode=s.j COLLATE utf8mb4_unicode_ci JOIN perusahaan_asuransi pa ON pa.nama=s.p COLLATE utf8mb4_unicode_ci
WHERE NOT EXISTS (SELECT 1 FROM polis_asuransi x WHERE x.armada_id=a.id AND x.jenis_asuransi_id=ja.id AND x.is_active_version=1 AND COALESCE(x.no_polis,'')=COALESCE(s.np,'') COLLATE utf8mb4_unicode_ci);

INSERT INTO polis_asuransi (armada_id,parent_id,is_active_version,status_polis,aset_type,aset_id,jenis_asuransi_id,perusahaan_asuransi_id,agen_asuransi_id,no_polis,nilai_pertanggungan,nilai_premi,berlaku_on,berlaku_off,share_sejenis,shared_armada_ids,keterangan,created_at,updated_at)
SELECT a.id,NULL,1,'aktif','crane',a.id,ja.id,pa.id,NULL,s.np,s.v,s.pr,s.d1,s.d2,s.sf,JSON_ARRAY(),s.ket,NOW(),NOW()
FROM (
SELECT 'BL 62' AS k,0 AS sf,'CPM' AS j,'PT. Asuransi Umum Mega' AS p,NULL AS np,1350000000 AS v,11475000 AS pr,NULL AS d1,NULL AS d2,'Rate 0.85% (Menunggu polis 2026)' AS ket
UNION ALL SELECT 'BL 53',0,'CPM','PT. Asuransi Umum Mega',NULL,2000000000,17000000,NULL,NULL,'Rate 0.85% (Menunggu polis 2026)'
UNION ALL SELECT 'BL 43',0,'CPM','PT. Asuransi Umum Mega',NULL,2000000000,17000000,NULL,NULL,'Rate 0.85% (Menunggu polis 2026)'
UNION ALL SELECT 'T 28',0,'CPM','PT. Malacca Trust Wuwungan Insurance Tbk',NULL,26500000,185500,NULL,NULL,'Mata uang: JPY 26,500,000 | Rate 0.70% (Menunggu polis 2026)'
UNION ALL SELECT 'K 16',0,'CPM','PT. Malacca Trust Wuwungan Insurance Tbk',NULL,16000000,112000,NULL,NULL,'Mata uang: JPY 16,000,000 | Rate 0.70% (Menunggu polis 2026)'
UNION ALL SELECT 'MTC 12-08 / L 8006 UUE',0,'CPM','PT. Malacca Trust Wuwungan Insurance Tbk',NULL,1800000000,12600000,NULL,NULL,'Rate 0.70% (Menunggu polis 2026)'
UNION ALL SELECT 'K 34',0,'CPM','PT. Asuransi Umum Mega',NULL,34000000,289000,NULL,NULL,'Mata uang: JPY 34,000,000 | Rate 0.85% | Leasing Mitsubishi HC Capital'
UNION ALL SELECT 'ZC 50-01',0,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000050.00',18000000000,153000000,'2026-01-29','2027-01-29','Rate 0.85%'
UNION ALL SELECT 'ZC 50-01',0,'WOB','PT. Asuransi Wahana Tata',NULL,18000000000,0,'2026-11-20','2027-11-20','WOB'
UNION ALL SELECT 'ZH 10-03',1,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000148.00',9200000000,78200000,'2026-03-17','2027-03-17','Rate 0.85% (QS 027313)'
UNION ALL SELECT 'ZC 32-01',0,'WOB','PT. Asuransi Wahana Tata','098.4050.302.2026.000148.00',8500000000,72250000,'2026-03-17','2027-03-17','WOB | Rate 0.85% (QS 027313)'
UNION ALL SELECT 'SY 16-02',1,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000151.00',11500000000,97750000,'2026-03-17','2027-03-17','Rate 0.85% (QS 027305)'
UNION ALL SELECT 'MTC 801 / A 8895 UE',0,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000149.00',1200000000,10200000,'2026-03-31','2027-03-31','Rate 0.85% (QS 027320)'
UNION ALL SELECT 'SY 251',0,'CPM','PT. Asuransi Umum Mega',NULL,1750000000,14875000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'ZH 10-04',0,'CPM','PT. Asuransi Umum Mega',NULL,3200000000,27200000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'SY 253',0,'CPM','PT. Asuransi Umum Mega',NULL,1750000000,14875000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'SY 254',0,'CPM','PT. Asuransi Umum Mega',NULL,1750000000,14875000,'2026-11-07','2027-11-07','Rate 0.85%'
UNION ALL SELECT 'SY 16-01',0,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000273.00',6850000000,58225000,'2026-06-08','2027-06-08','Rate 0.85% (QS 318.502.2.0526.009605) | Leasing Mitsubishi HC Capital'
UNION ALL SELECT 'ZH 13-01',0,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000276.00',4000000000,34000000,'2026-06-08','2027-06-08','Rate 0.85% (QS 318.502.2.0256.009600)'
UNION ALL SELECT 'KO 11',0,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000278.00',14000000000,119000000,'2026-06-08','2027-06-08','Rate 0.85% (QS 318.502.2.0526.009608)'
UNION ALL SELECT 'MTC 12-03 / L 8130 UUD',0,'CPM','PT. Asuransi Umum Mega','098.1050.302.2026.000114.01',1800000000,15300000,'2026-04-01','2027-04-01','Rate 0.85%'
UNION ALL SELECT 'ZC 80-02',0,'CPM','PT. Asuransi Wahana Tata','098.4050.302.2026.000356.00',30000000000,255000000,'2026-07-11','2027-07-11','Rate 0.85% (QS 318.502.2.0726.017874) | Bank OCBC NISP'
UNION ALL SELECT 'SY 22-01',0,'CPM','PT. Asuransi Umum Mega','IP.04.02.26.000612',6500000000,55250000,'2026-10-14','2027-10-14','Rate 0.85% (QS 318.502.2.0726.017985)'
UNION ALL SELECT 'CT 60-01',0,'CPM','PT. Asuransi Umum Mega','IP.04.02.26.0000610',2800000000,23800000,'2026-10-14','2027-10-14','Rate 0.85% (QS 318.502.2.0726.018001)'
UNION ALL SELECT 'CT 60-02',0,'CPM','PT. Asuransi Umum Mega','IP.04.02.26.000609',2800000000,23800000,'2026-10-14','2027-10-14','Rate 0.85% (QS 318.502.2.0926.030410)'
UNION ALL SELECT 'PX 651',1,'CPM','PT. Asuransi Umum Mega','IP.04.02.26.000049',8000000000,68000000,'2026-10-14','2027-10-14','Rate 0.85% (QS 318.502.2.0926.030407)'
UNION ALL SELECT 'T 56',0,'CPM','PT. Asuransi Umum Mega',NULL,13500000000,114750000,NULL,NULL,'Rate 0.85% (Menunggu polis 2026)'
UNION ALL SELECT 'L 29',1,'CPM','PT. Asuransi Wahana Tata','098.1050.302.2026.000051.00',13500000000,114750000,'2026-01-20','2027-01-20','Rate 0.85% (QS 009524)'
UNION ALL SELECT 'HI 05',0,'CPM','PT. Asuransi Umum Mega',NULL,2500000000,21250000,'2026-06-10','2027-06-10','Rate 0.85%'
UNION ALL SELECT 'ZH 11-02',0,'CPM','PT. Asuransi Wahana Tata','098.1050.302.2026.000141.00',2800000000,23800000,'2026-04-02','2027-04-02','Rate 0.85% (QS 039084)'
UNION ALL SELECT 'KO 06',0,'WOB','PT. Asuransi Wahana Tata','FP.04.02.26',4000000000,40000000,'2026-07-30','2027-01-30','WOB | Rate 1.00% (QS 318.502.2.0726.021293)'
UNION ALL SELECT 'L 29',0,'WOB','PT. Asuransi Umum Mega','FP.04.02.26',6500000000,65000000,'2026-07-30','2027-01-30','WOB | Rate 1.00% (QS 318.502.2.0726.021293)'
UNION ALL SELECT 'SY 15-01',0,'CPM','PT. Asuransi Umum Mega',NULL,7900000000,67150000,NULL,NULL,'Rate 0.85% | QQ Sany Makmur Perkasa (Menunggu polis 2026)'
) s JOIN armada a ON a.kode=s.k COLLATE utf8mb4_unicode_ci JOIN jenis_asuransi ja ON ja.kode=s.j COLLATE utf8mb4_unicode_ci JOIN perusahaan_asuransi pa ON pa.nama=s.p COLLATE utf8mb4_unicode_ci
WHERE NOT EXISTS (SELECT 1 FROM polis_asuransi x WHERE x.armada_id=a.id AND x.jenis_asuransi_id=ja.id AND x.is_active_version=1 AND COALESCE(x.no_polis,'')=COALESCE(s.np,'') COLLATE utf8mb4_unicode_ci);

-- Update shared_armada_ids untuk 10 Polis Bareng
UPDATE polis_asuransi SET shared_armada_ids = JSON_ARRAY((SELECT id FROM armada WHERE kode='BL 57' LIMIT 1)) WHERE armada_id = (SELECT id FROM armada WHERE kode='BL 56' LIMIT 1) AND jenis_asuransi_id = (SELECT id FROM jenis_asuransi WHERE kode='CPM' LIMIT 1) AND no_polis = '098.4050.302.2026.000146.00' AND is_active_version = 1;
UPDATE polis_asuransi SET shared_armada_ids = JSON_ARRAY((SELECT id FROM armada WHERE kode='H 02' LIMIT 1),(SELECT id FROM armada WHERE kode='K 45' LIMIT 1),(SELECT id FROM armada WHERE kode='T 47' LIMIT 1),(SELECT id FROM armada WHERE kode='T 42' LIMIT 1),(SELECT id FROM armada WHERE kode='K 27' LIMIT 1)) WHERE armada_id = (SELECT id FROM armada WHERE kode='K 48' LIMIT 1) AND jenis_asuransi_id = (SELECT id FROM jenis_asuransi WHERE kode='CPM' LIMIT 1) AND no_polis = '098.1050.302.2026.000115.01' AND is_active_version = 1;
UPDATE polis_asuransi SET shared_armada_ids = JSON_ARRAY((SELECT id FROM armada WHERE kode='K 31' LIMIT 1),(SELECT id FROM armada WHERE kode='K 40' LIMIT 1),(SELECT id FROM armada WHERE kode='K 41' LIMIT 1)) WHERE armada_id = (SELECT id FROM armada WHERE kode='K 58' LIMIT 1) AND jenis_asuransi_id = (SELECT id FROM jenis_asuransi WHERE kode='CPM' LIMIT 1) AND no_polis = '098.4050.302.2026.000140.00' AND is_active_version = 1;
UPDATE polis_asuransi SET shared_armada_ids = JSON_ARRAY((SELECT id FROM armada WHERE kode='K 44' LIMIT 1),(SELECT id FROM armada WHERE kode='K 73' LIMIT 1)) WHERE armada_id = (SELECT id FROM armada WHERE kode='BL 71' LIMIT 1) AND jenis_asuransi_id = (SELECT id FROM jenis_asuransi WHERE kode='CPM' LIMIT 1) AND no_polis = '098.4050.302.2026.000179.01' AND is_active_version = 1;
UPDATE polis_asuransi SET shared_armada_ids = JSON_ARRAY((SELECT id FROM armada WHERE kode='T 45' LIMIT 1),(SELECT id FROM armada WHERE kode='T 16' LIMIT 1)) WHERE armada_id = (SELECT id FROM armada WHERE kode='T 23' LIMIT 1) AND jenis_asuransi_id = (SELECT id FROM jenis_asuransi WHERE kode='CPM' LIMIT 1) AND no_polis = '098.1050.302.2026.000170.00' AND is_active_version = 1;
UPDATE polis_asuransi SET shared_armada_ids = JSON_ARRAY((SELECT id FROM armada WHERE kode='XP 04' LIMIT 1)) WHERE armada_id = (SELECT id FROM armada WHERE kode='XP 03' LIMIT 1) AND jenis_asuransi_id = (SELECT id FROM jenis_asuransi WHERE kode='CPM' LIMIT 1) AND no_polis = '100805072600034' AND is_active_version = 1;
UPDATE polis_asuransi SET shared_armada_ids = JSON_ARRAY((SELECT id FROM armada WHERE kode='CT 10-01' LIMIT 1),(SELECT id FROM armada WHERE kode='CT 10-02' LIMIT 1)) WHERE armada_id = (SELECT id FROM armada WHERE kode='ZH 10-03' LIMIT 1) AND jenis_asuransi_id = (SELECT id FROM jenis_asuransi WHERE kode='CPM' LIMIT 1) AND no_polis = '098.4050.302.2026.000148.00' AND is_active_version = 1;
UPDATE polis_asuransi SET shared_armada_ids = JSON_ARRAY((SELECT id FROM armada WHERE kode='K 71' LIMIT 1)) WHERE armada_id = (SELECT id FROM armada WHERE kode='SY 16-02' LIMIT 1) AND jenis_asuransi_id = (SELECT id FROM jenis_asuransi WHERE kode='CPM' LIMIT 1) AND no_polis = '098.4050.302.2026.000151.00' AND is_active_version = 1;
UPDATE polis_asuransi SET shared_armada_ids = JSON_ARRAY((SELECT id FROM armada WHERE kode='PX 657' LIMIT 1),(SELECT id FROM armada WHERE kode='PX 703' LIMIT 1)) WHERE armada_id = (SELECT id FROM armada WHERE kode='PX 651' LIMIT 1) AND jenis_asuransi_id = (SELECT id FROM jenis_asuransi WHERE kode='CPM' LIMIT 1) AND no_polis = 'IP.04.02.26.000049' AND is_active_version = 1;
UPDATE polis_asuransi SET shared_armada_ids = JSON_ARRAY((SELECT id FROM armada WHERE kode='KO 01' LIMIT 1)) WHERE armada_id = (SELECT id FROM armada WHERE kode='L 29' LIMIT 1) AND jenis_asuransi_id = (SELECT id FROM jenis_asuransi WHERE kode='CPM' LIMIT 1) AND no_polis = '098.1050.302.2026.000051.00' AND is_active_version = 1;

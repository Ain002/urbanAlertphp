UPDATE type_probleme
   SET pu_mga = CASE code
       WHEN 'eau' THEN 250000
       WHEN 'electricite' THEN 350000
       WHEN 'route' THEN 1000000
       WHEN 'transport' THEN 300000
       WHEN 'autre' THEN 250000
   END
 WHERE pu_mga IS NULL
   AND code IN ('eau', 'electricite', 'route', 'transport', 'autre');

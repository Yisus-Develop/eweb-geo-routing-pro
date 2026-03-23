<?php
add_action('rest_api_init', function () {
  register_rest_route('mcgeo/v1', '/cities', [
    'methods'  => WP_REST_Server::READABLE,
    'callback' => 'mcgeo_rest_cities',
    'permission_callback' => '__return_true',
    'args' => [
      'country' => ['required' => true, 'type'=>'string'],
      'q'       => ['required' => false, 'type'=>'string'],
      'limit'   => ['required' => false, 'type'=>'integer', 'default' => 25],
      'state'   => ['required' => false, 'type'=>'string'], // opcional: state_code
    ]
  ]);
});

function mcgeo_rest_cities( WP_REST_Request $req ){
  global $wpdb;
  $t = $wpdb->prefix . 'mc_geo_places'; // xqkdf_mc_geo_places en tu sitio

  $country = strtolower( sanitize_text_field( $req->get_param('country') ?? '' ) );
  $qraw    = (string) $req->get_param('q');
  $state   = $req->get_param('state') ? strtolower( sanitize_text_field($req->get_param('state')) ) : null;
  $limit   = max(1, min(100, intval($req->get_param('limit') ?? 25)));

  if (!$country) return new WP_REST_Response([], 200);

  // Base: solo ciudades del país
  $where   = ["c.type = 'city'", "LOWER(c.country_iso2) = %s"];
  $params  = [$country];

  // Filtro por state_code (opcional)
  if ($state) {
    $where[] = "LOWER(c.state_code) = %s";
    $params[] = $state;
  }

  // Búsqueda por texto (tolerante)
  $likes = [];
  if (strlen($qraw)) {
    $q = strtolower( sanitize_text_field($qraw) );
    $like = '%' . $wpdb->esc_like($q) . '%';
    $likes[] = "LOWER(c.name) LIKE %s";
    $likes[] = "LOWER(c.normalized) LIKE %s";
    $likes[] = "LOWER(c.slug) LIKE %s";
    array_push($params, $like, $like, $like);
  }

  $sql = "
    SELECT 
      c.id,
      c.name,
      c.slug,
      c.state_code,
      c.country_iso2,
      s.name AS state_name
    FROM {$t} c
    LEFT JOIN {$t} s 
      ON s.id = c.parent_id AND s.type = 'state'
    WHERE " . implode(' AND ', $where);

  if ($likes){
    $sql .= " AND (" . implode(' OR ', $likes) . ")";
  }

  // Prioriza coincidencia exacta por nombre y luego alfabético
  $sql .= " ORDER BY (CASE WHEN LOWER(c.name) = %s THEN 0 ELSE 1 END), c.name ASC LIMIT %d";
  $params[] = strtolower($qraw ?? '');
  $params[] = $limit;

  $rows = $wpdb->get_results( $wpdb->prepare($sql, $params), ARRAY_A ) ?: [];

  $out = array_map(function($r){
    $label = $r['state_name'] ? "{$r['name']} ({$r['state_name']})" : $r['name'];
    return [
      'id'       => (int)$r['id'],
      'name'     => $r['name'],
      'state'    => $r['state_name'],
      'stateCode'=> $r['state_code'],
      'country'  => $r['country_iso2'],
      'label'    => $label,
      'slug'     => $r['slug'],
    ];
  }, $rows);

  return new WP_REST_Response($out, 200);
}

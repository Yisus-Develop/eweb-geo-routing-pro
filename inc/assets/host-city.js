(function($){
  function inputFromFieldSelector(selector){
    var $f = $(selector);
    if (!$f.length) return $();
    var $i = $f.find('input[type="text"], input[type="number"], input');
    return $i.first();
  }

  function findInputByAcf(name, key){
    // 1) por data-name
    var $in = inputFromFieldSelector('.acf-field[data-name="'+name+'"]');
    if ($in.length) return $in;
    // 2) por data-key (field key)
    $in = inputFromFieldSelector('.acf-field[data-key="'+key+'"]');
    if ($in.length) return $in;
    // 3) por name="acf[field_KEY]" o id="#acf-field_KEY"
    var nAttr = 'acf['+key+']';
    $in = $('input[name="'+nAttr+'"]');
    if ($in.length) return $in.first();
    $in = $('#acf-'+key);
    return $in.first();
  }

  function attachAuto(){
    var cfg   = (window.MCGEO_HOST_CITY||{});
    var iso2  = cfg.iso2 || '';
    var rest  = cfg.rest || '';
    var limit = cfg.limit || 12;
    var keys  = cfg.field_keys || {};

    // busca inputs usando data-name y/o keys que pasamos desde PHP
    var $name = findInputByAcf('host_city_name', keys.name);
    var $id   = findInputByAcf('host_city_id',   keys.id);

    if (!$name.length || !$id.length || !rest) return;

    $name.attr('autocomplete','off');

    // dropdown pegado al <body> para evitar overflow en tablas ACF
    var $wrap = $('<div class="mcgeo-suggest" />').hide().appendTo('body');
    var timer = null, last='';

    function positionDropdown(){
      var off = $name.offset();
      $wrap.css({
        left: off.left,
        top:  off.top + $name.outerHeight(),
        width:$name.outerWidth()
      });
    }

    function fetchCities(q){
      if (!iso2 || !q){ $wrap.hide().empty(); return; }
      $.getJSON(rest+'?country='+encodeURIComponent(iso2)+'&q='+encodeURIComponent(q)+'&limit='+limit, function(list){
        $wrap.empty();
        if (!list || !list.length){ $wrap.hide(); return; }
        list.forEach(function(row){
          var label = row.name + (row.state_code ? ' — '+row.state_code : '');
          $('<div class="mcgeo-suggest__item"/>')
            .text(label)
            .on('mousedown', function(e){
              e.preventDefault();
              $name.val(row.name).trigger('change');
              $id.val(row.id).trigger('change');
              $wrap.hide().empty();
            })
            .appendTo($wrap);
        });
        positionDropdown();
        $wrap.show();
      });
    }

    $name.on('input', function(){
      var q = ($name.val()||'').trim();
      $id.val('').trigger('change'); // limpia ID si cambian texto
      if (q===last) return; last=q;
      clearTimeout(timer); timer=setTimeout(function(){ fetchCities(q); }, 200);
    });

    $(window).on('scroll resize', positionDropdown);
    $(document).on('click', function(e){
      if (!$(e.target).closest($wrap).length && !$(e.target).is($name)) $wrap.hide();
    });
  }

  if (window.acf){
    acf.addAction('ready', attachAuto);
    acf.addAction('append', attachAuto);
  } else {
    $(attachAuto);
  }
})(jQuery);

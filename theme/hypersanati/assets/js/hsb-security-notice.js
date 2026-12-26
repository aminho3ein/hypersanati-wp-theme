(function () {
  'use strict';
  var effects=['static','blink','scroll','bounce','loop','fade','pulse','float','glow'];
  var speeds={'very-slow':18,slow:30,normal:48,fast:75,'very-fast':110};
  var directions={
    ltr:[1,0],rtl:[-1,0],ttb:[0,1],btt:[0,-1],
    'diag-dr':[1,1],'diag-dl':[-1,1],'diag-ur':[1,-1],'diag-ul':[-1,-1]
  };
  function motionRange(direction,overflow,verticalRange){
    var axes=directions[direction]||directions.ltr;
    var low=overflow>0?0:-Math.min(80,Math.max(0,-overflow));
    var high=Math.max(0,overflow);
    return {
      x1:axes[0]>0?low:axes[0]<0?high:0,
      x2:axes[0]>0?high:axes[0]<0?low:0,
      y1:axes[1]<0?verticalRange:0,
      y2:axes[1]>0?verticalRange:0
    };
  }
  function init() {
    var reduced=window.matchMedia('(prefers-reduced-motion: reduce)');
    document.querySelectorAll('.hsb-security-notice').forEach(function(bar){
      var viewport=bar.querySelector('.hsbn-viewport');
      var msg=bar.querySelector('.hsbn-message');
      var icon=bar.querySelector('.hsbn-icon');
      var form=bar.closest('#hsbn-admin-form');
      var scheduled=false;
      var track=null, lastLoopKey='', lastUnitWidth=0;
      var separators={star:'✦',diamond:'◆',dot:'●',line:'|'};
      function currentSpeed(){
        var speed=48;
        Object.keys(speeds).forEach(function(k){if(bar.classList.contains('hsb-notice-speed-'+k))speed=speeds[k];});
        return speed;
      }
      function clearLoop(){
        bar.classList.remove('is-loop-ready');
      }
      function loopItem(){
        var item=document.createElement('span');
        var copy=document.createElement('span');
        var sep=document.createElement('span');
        item.className='hsbn-loop-item';
        copy.className='hsbn-loop-copy';
        sep.className='hsbn-loop-sep';
        copy.textContent=msg.textContent;
        sep.textContent=separators[bar.dataset.hsbnSeparator]||separators.star;
        item.appendChild(copy);item.appendChild(sep);
        return item;
      }
      function updateLoop(){
        clearMotion();
        if(!viewport.clientWidth||!msg.textContent.trim()){clearLoop();return;}
        if(!track){
          track=document.createElement('div');
          track.className='hsbn-loop-track';
          track.setAttribute('aria-hidden','true');
          viewport.appendChild(track);
        }
        var key=JSON.stringify([msg.textContent,bar.dataset.hsbnSeparator,viewport.clientWidth,getComputedStyle(bar).fontSize,getComputedStyle(bar).fontWeight]);
        bar.classList.add('is-loop-ready');
        var firstItem=track.querySelector('.hsbn-loop-item');
        var measured=firstItem?firstItem.getBoundingClientRect().width:0;
        if(key!==lastLoopKey||!measured||Math.abs(measured-lastUnitWidth)>.25){
          var group=document.createElement('div');
          group.className='hsbn-loop-group';
          group.appendChild(loopItem());
          track.replaceChildren(group);
          var unit=group.firstElementChild.getBoundingClientRect().width;
          if(!unit){clearLoop();return;}
          var count=Math.max(1,Math.ceil((viewport.clientWidth+1)/unit));
          for(var i=1;i<count;i++)group.appendChild(loopItem());
          track.appendChild(group.cloneNode(true));
          lastLoopKey=key;lastUnitWidth=unit;
        }
        var period=track.firstElementChild.getBoundingClientRect().width;
        if(!period||period<viewport.clientWidth){clearLoop();return;}
        var right=bar.dataset.hsbnDirection!=='rtl';
        bar.style.setProperty('--hsbn-loop-from',(right?-period:0)+'px');
        bar.style.setProperty('--hsbn-loop-to',(right?0:-period)+'px');
        bar.style.setProperty('--hsbn-loop-time',(period/currentSpeed())+'s');
      }
      function animated(){return !bar.classList.contains('hsb-notice-effect-static')&&!reduced.matches;}
      function clearMotion(){
        bar.classList.remove('is-scroll-ready','has-horizontal-motion','has-vertical-motion');
      }
      function updateMotion(){
        var moving=bar.classList.contains('hsb-notice-effect-scroll')||bar.classList.contains('hsb-notice-effect-bounce');
        if(animated()){bar.tabIndex=0;}else{bar.removeAttribute('tabindex');bar.classList.remove('is-paused');}
        if(bar.classList.contains('hsb-notice-effect-loop')&&animated()&&!bar.classList.contains('is-paused')){
          updateLoop();return;
        }
        clearLoop();
        if(!moving||!animated()||bar.classList.contains('is-paused')||!viewport.clientWidth){
          clearMotion();return;
        }
        var dir=bar.dataset.hsbnDirection||'ltr';
        var axes=directions[dir]||directions.ltr;
        var verticalRange=22;
        bar.classList.add('is-scroll-ready');
        bar.classList.toggle('has-horizontal-motion',axes[0]!==0);
        bar.classList.toggle('has-vertical-motion',axes[1]!==0);
        var r=motionRange(dir,msg.scrollWidth-viewport.clientWidth,verticalRange);
        var distance=Math.hypot(r.x2-r.x1,r.y2-r.y1);
        if(distance<.5){clearMotion();return;}
        var seconds=Math.max(1.15,Math.min(60,distance/currentSpeed()));
        bar.style.setProperty('--hsbn-y-range',verticalRange+'px');
        bar.style.setProperty('--hsbn-from-x',r.x1+'px');
        bar.style.setProperty('--hsbn-to-x',r.x2+'px');
        bar.style.setProperty('--hsbn-from-y',r.y1+'px');
        bar.style.setProperty('--hsbn-to-y',r.y2+'px');
        bar.style.setProperty('--hsbn-scroll-time',seconds+'s');
      }
      function schedule(){
        if(scheduled)return;
        scheduled=true;
        requestAnimationFrame(function(){scheduled=false;updateMotion();});
      }
      function togglePause(){
        if(!animated())return;
        bar.classList.toggle('is-paused');
        schedule();
      }
      bar.addEventListener('keydown',function(e){
        if(e.target===bar&&(e.key==='Enter'||e.key===' ')){e.preventDefault();togglePause();}
      });
      // Touch visitors can pause/resume by tapping; desktop pauses on hover.
      var touchStart=null;
      bar.addEventListener('pointerdown',function(e){
        if(e.pointerType==='touch')touchStart=[e.clientX,e.clientY];
      });
      bar.addEventListener('pointerup',function(e){
        if(e.pointerType==='touch'&&touchStart&&Math.hypot(e.clientX-touchStart[0],e.clientY-touchStart[1])<10)togglePause();
        touchStart=null;
      });
      bar.addEventListener('pointercancel',function(){touchStart=null;});
      if(form){
        function field(key){return form.querySelector('[data-hsbn="'+key+'"]');}
        function directionOptions(){
          var loop=field('effect').value==='loop', select=field('direction');
          if(loop&&select.value!=='ltr'&&select.value!=='rtl')select.value='ltr';
          Array.prototype.forEach.call(select.options,function(o){o.disabled=loop&&o.value!=='ltr'&&o.value!=='rtl';});
        }
        directionOptions();
        function preview(){
          directionOptions();
          msg.textContent=field('message').value;
          icon.hidden=!field('icon').checked;
          effects.forEach(function(v){bar.classList.remove('hsb-notice-effect-'+v);});
          Object.keys(speeds).forEach(function(v){bar.classList.remove('hsb-notice-speed-'+v);});
          bar.classList.add('hsb-notice-effect-'+field('effect').value,'hsb-notice-speed-'+field('speed').value);
          bar.dataset.hsbnDirection=field('direction').value;
          bar.dataset.hsbnSeparator=field('separator').value;
          ['top','right','bottom','left'].forEach(function(side){
            bar.style.setProperty('--hsbn-pad-'+side,Math.max(0,Math.min(80,Number(field('pad_'+side).value)||0))+'px');
          });
          bar.style.setProperty('--hsbn-bg',field('background').value);
          bar.style.setProperty('--hsbn-color',field('color').value);
          bar.style.setProperty('--hsbn-size',Math.max(12,Math.min(24,Number(field('size').value)||14))+'px');
          bar.style.setProperty('--hsbn-weight',field('weight').value==='bold'?'700':'400');
          bar.classList.remove('is-paused');
          schedule();
        }
        form.addEventListener('input',preview);
        form.addEventListener('change',preview);
      }
      window.addEventListener('resize',schedule);
      if(reduced.addEventListener)reduced.addEventListener('change',schedule);
      if(document.fonts&&document.fonts.ready)document.fonts.ready.then(schedule);
      updateMotion();
    });
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);
  else init();
}());

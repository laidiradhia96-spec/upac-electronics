(function () {
  'use strict';

  var CONFIG = {
    background: '#FFFFFF',
    imageY: 0,
    hold: 4200,
    crumple: { segments: 32, amplitude: 1 },
    itemWidth: 0,
    itemHeight: 0,
    gap: 1,
    radius: 0.035,
    dragSens: 0.42,
    direction: 1,
    bounce: 0.18,
    hover: 0.14,
    speed: { transition: 560 },
    perspective: 1500,
    dprCap: 2
  };

  function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
  }

  function lerp(a, b, t) {
    return a + (b - a) * t;
  }

  function easeOutBack(t, bounce) {
    var c1 = 1.70158 + bounce * 2;
    var c3 = c1 + 1;
    var p = t - 1;
    return 1 + c3 * p * p * p + c1 * p * p;
  }

  function signedOffset(index, active, total) {
    var offset = index - active;
    if (offset > total / 2) { offset -= total; }
    if (offset < -total / 2) { offset += total; }
    return offset;
  }

  function parseVar(style, name, fallback) {
    var value = parseFloat(style.getPropertyValue(name));
    return isFinite(value) ? value : fallback;
  }

  function readMetrics(root, stage) {
    var style = window.getComputedStyle(root);
    var cardW = CONFIG.itemWidth > 0 ? CONFIG.itemWidth : parseVar(style, '--cf-card-w', 400);
    var steps = [
      0,
      parseVar(style, '--cf-step-1', 330) * CONFIG.gap,
      parseVar(style, '--cf-step-2', 450) * CONFIG.gap,
      parseVar(style, '--cf-step-3', 540) * CONFIG.gap
    ];
    var zs = [
      0,
      parseVar(style, '--cf-z-1', -120),
      parseVar(style, '--cf-z-2', -250),
      parseVar(style, '--cf-z-3', -360)
    ];
    var rots = [
      0,
      parseVar(style, '--cf-rot-1', 14),
      parseVar(style, '--cf-rot-2', 24),
      parseVar(style, '--cf-rot-3', 32)
    ];
    var scales = [
      parseVar(style, '--cf-scale-active', 1.12),
      parseVar(style, '--cf-scale-1', 0.66),
      parseVar(style, '--cf-scale-2', 0.54),
      parseVar(style, '--cf-scale-3', 0.45)
    ];
    var opacities = [
      1,
      parseVar(style, '--cf-opacity-1', 0.9),
      parseVar(style, '--cf-opacity-2', 0.72),
      parseVar(style, '--cf-opacity-3', 0.5)
    ];
    var duration = parseVar(style, '--cf-duration', CONFIG.speed.transition);

    return {
      width: stage.clientWidth || root.clientWidth || 1,
      height: stage.clientHeight || 1,
      cardWidth: cardW,
      cardHeight: CONFIG.itemHeight > 0 ? CONFIG.itemHeight : cardW,
      perspective: parseVar(style, '--cf-perspective', CONFIG.perspective),
      steps: steps,
      zs: zs,
      rotations: rots,
      scales: scales,
      opacities: opacities,
      maxDistance: window.innerWidth < 640 ? 1 : 3,
      duration: duration > 0 ? duration : CONFIG.speed.transition
    };
  }

  function compileShader(gl, type, source) {
    var shader = gl.createShader(type);
    gl.shaderSource(shader, source);
    gl.compileShader(shader);
    if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
      var log = gl.getShaderInfoLog(shader) || 'Shader compilation failed';
      gl.deleteShader(shader);
      throw new Error(log);
    }
    return shader;
  }

  function setTextureParameters(gl) {
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
  }

  function loadTexture(gl, src) {
    return new Promise(function (resolve, reject) {
      var image = new Image();
      image.decoding = 'async';
      image.onload = function () {
        var texture = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, texture);
        gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false);
        setTextureParameters(gl);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, image);
        resolve(texture);
      };
      image.onerror = reject;
      image.src = src;
    });
  }

  function createRenderer(root, stage, canvas, cards, metrics) {
    var options = { alpha: true, antialias: true, depth: false, stencil: false, premultipliedAlpha: false, preserveDrawingBuffer: true };
    var gl = canvas.getContext('webgl', options) || canvas.getContext('experimental-webgl', options);
    if (!gl) { return Promise.reject(new Error('WebGL unavailable')); }

    var vertexSource = [
      'precision highp float;',
      'attribute vec2 aUv;',
      'uniform vec2 uResolution;',
      'uniform float uPerspective;',
      'uniform float uCardW;',
      'uniform float uX;',
      'uniform float uY;',
      'uniform float uZ;',
      'uniform float uRotation;',
      'uniform float uScale;',
      'uniform float uCrumple;',
      'uniform float uSeed;',
      'uniform float uTime;',
      'uniform float uHover;',
      'varying vec2 vUv;',
      'varying vec3 vNormal;',
      '',
      'vec3 surface(vec2 uv) {',
      '  vec2 p = uv - vec2(0.5);',
      '  float edge = clamp(max(abs(p.x), abs(p.y)) * 2.0, 0.0, 1.0);',
      '  float foldWave = sin(uv.x * 17.0 + uSeed * 1.7 + uTime * 0.85) * sin(uv.y * 13.0 - uSeed + uTime * 0.55);',
      '  float crease = sin((uv.x + uv.y) * 29.0 + uSeed * 3.0);',
      '  float amount = uCrumple * (0.55 + 0.45 * edge) * ' + CONFIG.crumple.amplitude.toFixed(3) + ';',
      '  float depth = (foldWave * 0.26 + crease * 0.12 + edge * 0.18) * amount * uCardW;',
      '  float collapse = smoothstep(0.35, 1.0, uCrumple);',
      '  vec2 q = p * (1.0 - 0.62 * collapse);',
      '  float angle = uCrumple * (1.25 + 0.45 * sin(uSeed * 2.3));',
      '  float ca = cos(angle);',
      '  float sa = sin(angle);',
      '  q = mat2(ca, -sa, sa, ca) * q;',
      '  q.x -= sign(p.x) * collapse * 0.1 * edge;',
      '  q.y -= sign(p.y) * collapse * 0.07 * edge;',
      '  float lift = uHover * (1.0 - edge) * uCardW * 0.04;',
      '  return vec3(q * uCardW, depth + lift);',
      '}',
      '',
      'void main() {',
      '  vec3 local = surface(aUv);',
      '  vec3 px = surface(aUv + vec2(0.012, 0.0));',
      '  vec3 py = surface(aUv + vec2(0.0, 0.012));',
      '  vec3 n = -normalize(cross(px - local, py - local) + vec3(0.00001));',
      '  float c = cos(uRotation);',
      '  float s = sin(uRotation);',
      '  vec3 rotated = vec3(local.x * c + local.z * s, local.y, -local.x * s + local.z * c);',
      '  vec3 nr = vec3(n.x * c + n.z * s, n.y, -n.x * s + n.z * c);',
      '  rotated *= uScale;',
      '  rotated += vec3(uX, uY, uZ);',
      '  float denom = max(uPerspective - rotated.z, 1.0);',
      '  float sx = rotated.x * uPerspective / denom;',
      '  float sy = rotated.y * uPerspective / denom;',
      '  gl_Position = vec4(sx / (uResolution.x * 0.5), -sy / (uResolution.y * 0.5), 0.0, 1.0);',
      '  vUv = aUv;',
      '  vNormal = nr;',
      '}'
    ].join('\n');

    var fragmentSource = [
      'precision mediump float;',
      'uniform sampler2D uTexture;',
      'uniform vec3 uPaperColor;',
      'uniform float uOpacity;',
      'uniform float uRadius;',
      'uniform highp float uCrumple;',
      'varying vec2 vUv;',
      'varying vec3 vNormal;',
      '',
      'float roundedBoxSdf(vec2 uv) {',
      '  vec2 p = uv - vec2(0.5);',
      '  vec2 q = abs(p) - vec2(0.5);',
      '  return length(max(q + vec2(uRadius), 0.0)) + min(max(q.x, q.y), 0.0) - uRadius;',
      '}',
      '',
      'void main() {',
      '  float d = roundedBoxSdf(vUv);',
      '  float soft = max(uRadius * 0.3, 0.006);',
      '  float mask = 1.0 - smoothstep(0.0, soft, d);',
      '  if (mask < 0.01) discard;',
      '  vec2 tuv = vUv;',
      '  vec3 color = gl_FrontFacing ? texture2D(uTexture, tuv).rgb : uPaperColor;',
      '  gl_FragColor = vec4(color, mask * uOpacity);',
      '}'
    ].join('\n');

    var vertexShader;
    var fragmentShader;
    var program;
    try {
      vertexShader = compileShader(gl, gl.VERTEX_SHADER, vertexSource);
      fragmentShader = compileShader(gl, gl.FRAGMENT_SHADER, fragmentSource);
      program = gl.createProgram();
      gl.attachShader(program, vertexShader);
      gl.attachShader(program, fragmentShader);
      gl.linkProgram(program);
      if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
        throw new Error(gl.getProgramInfoLog(program) || 'Program link failed');
      }
    } catch (error) {
      return Promise.reject(error);
    }

    var loc = {
      uv: gl.getAttribLocation(program, 'aUv'),
      resolution: gl.getUniformLocation(program, 'uResolution'),
      perspective: gl.getUniformLocation(program, 'uPerspective'),
      cardWidth: gl.getUniformLocation(program, 'uCardW'),
      x: gl.getUniformLocation(program, 'uX'),
      y: gl.getUniformLocation(program, 'uY'),
      z: gl.getUniformLocation(program, 'uZ'),
      rotation: gl.getUniformLocation(program, 'uRotation'),
      scale: gl.getUniformLocation(program, 'uScale'),
      crumple: gl.getUniformLocation(program, 'uCrumple'),
      seed: gl.getUniformLocation(program, 'uSeed'),
      time: gl.getUniformLocation(program, 'uTime'),
      hover: gl.getUniformLocation(program, 'uHover'),
      texture: gl.getUniformLocation(program, 'uTexture'),
      paperColor: gl.getUniformLocation(program, 'uPaperColor'),
      opacity: gl.getUniformLocation(program, 'uOpacity'),
      radius: gl.getUniformLocation(program, 'uRadius')
    };

    var segments = clamp(Math.round(CONFIG.crumple.segments), 8, 48);
    var vertices = [];
    var indices = [];
    var iy;
    var ix;
    for (iy = 0; iy <= segments; iy++) {
      for (ix = 0; ix <= segments; ix++) {
        vertices.push(ix / segments - 0.5, iy / segments - 0.5, ix / segments, 1 - iy / segments);
      }
    }
    for (iy = 0; iy < segments; iy++) {
      for (ix = 0; ix < segments; ix++) {
        var a = iy * (segments + 1) + ix;
        var b = a + 1;
        var c = a + segments + 1;
        var d = c + 1;
        indices.push(a, b, c, b, d, c);
      }
    }

    var vertexBuffer = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, vertexBuffer);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(vertices), gl.STATIC_DRAW);
    var indexBuffer = gl.createBuffer();
    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, indexBuffer);
    gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(indices), gl.STATIC_DRAW);

    var textures = new Array(cards.length);
    var texturePromises = cards.map(function (card, index) {
      var image = card.querySelector('img');
      if (!image || !image.getAttribute('src')) {
        textures[index] = null;
        card.setAttribute('data-gl-failed', 'true');
        return Promise.resolve();
      }
      return loadTexture(gl, image.currentSrc || image.src).then(function (texture) {
        textures[index] = texture;
      }).catch(function () {
        textures[index] = null;
        card.setAttribute('data-gl-failed', 'true');
      });
    });

    var currentMetrics = metrics;
    var renderer = {
      resize: function (nextMetrics) {
        currentMetrics = nextMetrics;
        var dpr = Math.min(window.devicePixelRatio || 1, CONFIG.dprCap);
        canvas.width = Math.max(1, Math.round(currentMetrics.width * dpr));
        canvas.height = Math.max(1, Math.round(currentMetrics.height * dpr));
        gl.viewport(0, 0, canvas.width, canvas.height);
      },
      render: function (items, now) {
        gl.viewport(0, 0, canvas.width, canvas.height);
        gl.clearColor(0, 0, 0, 0);
        gl.clear(gl.COLOR_BUFFER_BIT);
        gl.disable(gl.DEPTH_TEST);
        gl.enable(gl.BLEND);
        gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
        gl.useProgram(program);
        gl.activeTexture(gl.TEXTURE0);
        gl.uniform1i(loc.texture, 0);
        gl.uniform2f(loc.resolution, currentMetrics.width, currentMetrics.height);
        gl.uniform1f(loc.perspective, currentMetrics.perspective);
        gl.uniform1f(loc.cardWidth, currentMetrics.cardWidth);
        gl.uniform1f(loc.time, now * 0.001);
        gl.uniform1f(loc.radius, CONFIG.radius);
        gl.uniform3f(loc.paperColor, 0.96, 0.97, 0.985);

        gl.bindBuffer(gl.ARRAY_BUFFER, vertexBuffer);
        gl.enableVertexAttribArray(loc.uv);
        gl.vertexAttribPointer(loc.uv, 2, gl.FLOAT, false, 16, 8);
        gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, indexBuffer);

        var drawList = [];
        for (var i = 0; i < items.length; i++) {
          if (items[i] && items[i].visible && textures[i]) {
            drawList.push({ index: i, item: items[i] });
          }
        }
        drawList.sort(function (a, b) { return a.item.z - b.item.z; });

        for (var j = 0; j < drawList.length; j++) {
          var index = drawList[j].index;
          var item = drawList[j].item;
          gl.uniform1f(loc.x, item.x);
          gl.uniform1f(loc.y, item.y);
          gl.uniform1f(loc.z, item.z);
          gl.uniform1f(loc.rotation, item.rotation);
          gl.uniform1f(loc.scale, item.scale);
          gl.uniform1f(loc.crumple, item.crumple);
          gl.uniform1f(loc.seed, index * 0.91 + 1.3);
          gl.uniform1f(loc.hover, item.hover);
          gl.uniform1f(loc.opacity, item.opacity);
          gl.bindTexture(gl.TEXTURE_2D, textures[index]);
          gl.drawElements(gl.TRIANGLES, indices.length, gl.UNSIGNED_SHORT, 0);
        }
      },
      destroy: function () {
        for (var i = 0; i < textures.length; i++) {
          if (textures[i]) { gl.deleteTexture(textures[i]); }
        }
        gl.deleteBuffer(vertexBuffer);
        gl.deleteBuffer(indexBuffer);
        gl.deleteProgram(program);
        gl.deleteShader(vertexShader);
        gl.deleteShader(fragmentShader);
        var lose = gl.getExtension('WEBGL_lose_context');
        if (lose) { lose.loseContext(); }
      }
    };

    return Promise.all(texturePromises).then(function () {
      var loaded = textures.some(function (texture) { return !!texture; });
      if (!loaded) { throw new Error('No textures loaded'); }
      return renderer;
    });
  }

  function initialise(root) {
    var cards = Array.prototype.slice.call(root.querySelectorAll('[data-coverflow-card]'));
    if (!cards.length) { return; }

    var stage = root.querySelector('[data-coverflow-stage]');
    var canvas = root.querySelector('[data-coverflow-gl]');
    var prevButton = root.querySelector('[data-coverflow-prev]');
    var nextButton = root.querySelector('[data-coverflow-next]');
    var dots = Array.prototype.slice.call(root.querySelectorAll('[data-coverflow-dot]'));
    var count = root.querySelector('[data-coverflow-count]');
    var status = root.querySelector('[data-coverflow-status]');
    var progress = root.querySelector('[data-coverflow-progress]');
    var reduced = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var listeners = [];
    var wheelAccumulator = 0;
    var resizeRequest = 0;

    var state = {
      index: 0,
      renderedLayout: [],
      fromLayout: [],
      toLayout: [],
      transitionStart: 0,
      transitioning: false,
      dragging: false,
      dragStart: 0,
      drag: 0,
      moved: false,
      suppressClick: false,
      hoverIndex: -1,
      autoTimer: null,
      raf: 0,
      renderer: null,
      metrics: readMetrics(root, stage)
    };

    function on(target, type, handler, options) {
      target.addEventListener(type, handler, options);
      listeners.push({ target: target, type: type, handler: handler, options: options });
    }

    function cloneLayout(layout) {
      return layout.map(function (item) {
        return {
          x: item.x,
          y: item.y,
          z: item.z,
          rotation: item.rotation,
          scale: item.scale,
          opacity: item.opacity,
          visible: item.visible,
          distance: item.distance,
          dir: item.dir,
          crumple: item.crumple || 0,
          hover: item.hover || 0
        };
      });
    }

    function measureTextHeights() {
      cards.forEach(function (card) {
        var media = card.querySelector('.families-coverflow__media');
        card.upacTextHeight = media ? Math.max(0, card.offsetHeight - media.offsetHeight) : 0;
      });
    }

    function computeLayout(active, drag) {
      var metrics = state.metrics;
      return cards.map(function (card, index) {
        var offset = signedOffset(index, active, cards.length);
        var distance = Math.abs(offset);
        var dir = offset === 0 ? 1 : (offset < 0 ? -1 : 1);
        var bucket = Math.min(distance, 3);
        var visible = distance <= metrics.maxDistance;
        return {
          x: dir * metrics.steps[bucket] + drag,
          y: CONFIG.imageY,
          z: metrics.zs[bucket],
          rotation: -dir * metrics.rotations[bucket] * Math.PI / 180,
          scale: metrics.scales[bucket],
          opacity: visible ? metrics.opacities[bucket] : 0,
          visible: visible,
          distance: distance,
          dir: dir,
          crumple: 0,
          hover: 0
        };
      });
    }

    function applyDrag(layout, drag) {
      return layout.map(function (item) {
        var next = {};
        for (var key in item) {
          if (Object.prototype.hasOwnProperty.call(item, key)) { next[key] = item[key]; }
        }
        next.x = item.x + drag;
        return next;
      });
    }

    function applyDomLayout(items) {
      if (!root.classList.contains('has-webgl')) { return; }
      var metrics = state.metrics;
      for (var i = 0; i < items.length; i++) {
        var item = items[i];
        var card = cards[i];
        if (!item) { continue; }
        var factor = metrics.perspective / Math.max(metrics.perspective - item.z, 1);
        var projectedScale = item.scale * factor;
        var projectedX = item.x * factor;
        var projectedY = CONFIG.imageY * factor;
        var textHeight = card.upacTextHeight || 0;
        card.style.setProperty('--cf-gl-x', projectedX.toFixed(2) + 'px');
        card.style.setProperty('--cf-gl-y', (projectedY + projectedScale * textHeight / 2).toFixed(2) + 'px');
        card.style.setProperty('--cf-gl-scale', projectedScale.toFixed(4));
        card.style.setProperty('--cf-gl-opacity', item.opacity.toFixed(3));
        card.style.setProperty('--cf-gl-zindex', String(10 + Math.round(item.z)));
      }
    }

    function requestRender() {
      if (!state.raf) { state.raf = window.requestAnimationFrame(renderFrame); }
    }

    function renderFrame(now) {
      state.raf = 0;
      var items = state.renderedLayout;

      if (state.transitioning) {
        var progress = clamp((now - state.transitionStart) / state.metrics.duration, 0, 1);
        var eased = easeOutBack(progress, CONFIG.bounce);
        var peak = Math.sin(Math.PI * progress);
        items = state.fromLayout.map(function (from, index) {
          var to = state.toLayout[index] || from;
          var item = {};
          for (var key in to) {
            if (Object.prototype.hasOwnProperty.call(to, key)) { item[key] = to[key]; }
          }
          item.x = lerp(from.x, to.x, eased);
          item.z = lerp(from.z, to.z, eased);
          item.rotation = lerp(from.rotation, to.rotation, eased);
          item.scale = lerp(from.scale, to.scale, eased);
          item.opacity = lerp(from.opacity, to.opacity, eased);
          item.y = lerp(from.y, to.y, eased);
          var focus = from.distance === 0 || to.distance === 0 ? 1 : (item.distance <= 1 ? 0.35 : 0.08);
          item.crumple = clamp(peak * focus * (to.visible || from.visible ? 1 : 0), 0, 1);
          item.hover = state.hoverIndex === index && !reduced ? CONFIG.hover : 0;
          return item;
        });
        state.renderedLayout = items;
        if (progress >= 1) {
          state.transitioning = false;
          state.renderedLayout = cloneLayout(state.toLayout);
          items = state.renderedLayout;
        }
      } else {
        if (state.dragging) {
          state.renderedLayout = applyDrag(state.fromLayout, state.drag);
          items = state.renderedLayout;
        }
        for (var i = 0; i < items.length; i++) {
          if (items[i]) { items[i].hover = state.hoverIndex === i && !reduced ? CONFIG.hover : 0; }
        }
      }

      applyDomLayout(items);
      if (state.renderer) { state.renderer.render(items, now); }
      if (state.transitioning || state.dragging || state.hoverIndex >= 0) { requestRender(); }
    }

    function updateUi(active) {
      cards.forEach(function (card, index) {
        var offset = signedOffset(index, active, cards.length);
        var distance = Math.abs(offset);
        var isActive = index === active;
        card.setAttribute('data-distance', String(distance));
        card.setAttribute('data-dir', String(offset < 0 ? -1 : 1));
        card.classList.toggle('is-active', isActive);
        if (isActive) {
          card.setAttribute('aria-current', 'true');
          card.setAttribute('tabindex', '0');
          card.removeAttribute('aria-hidden');
        } else {
          card.removeAttribute('aria-current');
          card.setAttribute('tabindex', '-1');
          card.setAttribute('aria-hidden', 'true');
        }
      });

      dots.forEach(function (dot, index) {
        if (index === active) { dot.setAttribute('aria-current', 'true'); }
        else { dot.removeAttribute('aria-current'); }
      });

      var total = cards.length;
      var name = cards[active].getAttribute('data-name') || '';
      if (count) { count.textContent = String(active + 1).padStart(2, '0') + ' / ' + String(total).padStart(2, '0'); }
      if (status) { status.textContent = name; }
      if (progress) { progress.setAttribute('aria-label', 'Famille ' + (active + 1) + ' sur ' + total + ' : ' + name); }
    }

    function stopAutoplay() {
      if (state.autoTimer) {
        window.clearTimeout(state.autoTimer);
        state.autoTimer = null;
      }
    }

    function scheduleAutoplay() {
      stopAutoplay();
      if (reduced || document.hidden) { return; }
      state.autoTimer = window.setTimeout(function () {
        state.autoTimer = null;
        go(state.index + CONFIG.direction);
      }, CONFIG.hold);
    }

    function go(index, immediate) {
      var total = cards.length;
      var target = ((index % total) + total) % total;
      stopAutoplay();
      if (target === state.index && !state.transitioning) {
        scheduleAutoplay();
        return;
      }

      state.fromLayout = cloneLayout(state.renderedLayout.length ? state.renderedLayout : computeLayout(state.index, 0));
      state.index = target;
      state.toLayout = computeLayout(target, 0);
      state.drag = 0;
      state.transitionStart = performance.now();
      state.transitioning = !(immediate || reduced);
      if (!state.transitioning) {
        state.renderedLayout = cloneLayout(state.toLayout);
      }
      updateUi(target);
      requestRender();
      scheduleAutoplay();
    }

    function next() { go(state.index + CONFIG.direction); }
    function previous() { go(state.index - CONFIG.direction); }

    function onKeyDown(event) {
      if (event.key === 'ArrowRight') { event.preventDefault(); next(); }
      else if (event.key === 'ArrowLeft') { event.preventDefault(); previous(); }
      else if (event.key === 'Home') { event.preventDefault(); go(0); }
      else if (event.key === 'End') { event.preventDefault(); go(cards.length - 1); }
    }

    function onPointerDown(event) {
      if (event.pointerType === 'mouse' && event.button !== 0) { return; }
      stopAutoplay();
      state.dragging = true;
      state.dragStart = event.clientX;
      state.drag = 0;
      state.moved = false;
      state.suppressClick = false;
      state.transitioning = false;
      state.fromLayout = cloneLayout(state.renderedLayout.length ? state.renderedLayout : computeLayout(state.index, 0));
      try { stage.setPointerCapture(event.pointerId); } catch (error) {}
      requestRender();
    }

    function onPointerMove(event) {
      if (!state.dragging) { return; }
      var delta = event.clientX - state.dragStart;
      if (Math.abs(delta) > 6) { state.moved = true; }
      state.drag = delta * CONFIG.dragSens;
      requestRender();
    }

    function endDrag(event) {
      if (!state.dragging) { return; }
      state.dragging = false;
      try { stage.releasePointerCapture(event.pointerId); } catch (error) {}
      state.suppressClick = state.moved;
      var threshold = Math.min(90, state.metrics.cardWidth * 0.22);
      if (Math.abs(state.drag) > threshold) {
        var delta = state.drag < 0 ? CONFIG.direction : -CONFIG.direction;
        go(state.index + delta);
      } else {
        go(state.index);
      }
    }

    function onWheel(event) {
      var deltaX = event.deltaX * (event.deltaMode === 1 ? 16 : 1);
      var deltaY = event.deltaY * (event.deltaMode === 1 ? 16 : 1);
      if (Math.abs(deltaX) <= Math.abs(deltaY) * 1.2 || Math.abs(deltaX) <= 8) { return; }
      event.preventDefault();
      stopAutoplay();
      wheelAccumulator += deltaX;
      if (Math.abs(wheelAccumulator) > 45) {
        var delta = wheelAccumulator > 0 ? CONFIG.direction : -CONFIG.direction;
        wheelAccumulator = 0;
        go(state.index + delta);
      }
    }

    function onResize() {
      if (resizeRequest) { return; }
      resizeRequest = window.requestAnimationFrame(function () {
        resizeRequest = 0;
        state.metrics = readMetrics(root, stage);
        if (state.renderer) { state.renderer.resize(state.metrics); }
        measureTextHeights();
        if (!state.transitioning && !state.dragging) {
          state.renderedLayout = computeLayout(state.index, 0);
        }
        requestRender();
      });
    }

    function onVisibilityChange() {
      if (document.hidden) { stopAutoplay(); }
      else { scheduleAutoplay(); }
    }

    function disableWebGL() {
      root.classList.remove('has-webgl');
      cards.forEach(function (card) {
        card.style.removeProperty('--cf-gl-x');
        card.style.removeProperty('--cf-gl-y');
        card.style.removeProperty('--cf-gl-scale');
        card.style.removeProperty('--cf-gl-opacity');
        card.style.removeProperty('--cf-gl-zindex');
      });
      if (state.renderer) {
        state.renderer.destroy();
        state.renderer = null;
      }
      state.renderedLayout = computeLayout(state.index, 0);
      requestRender();
    }

    on(stage, 'keydown', onKeyDown);
    on(stage, 'pointerdown', onPointerDown);
    on(stage, 'pointermove', onPointerMove);
    on(stage, 'pointerup', endDrag);
    on(stage, 'pointercancel', endDrag);
    on(stage, 'wheel', onWheel, { passive: false });
    on(stage, 'pointerenter', stopAutoplay);
    on(stage, 'pointerleave', function () {
      state.hoverIndex = -1;
      if (!state.dragging) { scheduleAutoplay(); }
      requestRender();
    });
    on(stage, 'click', function (event) {
      if (state.suppressClick) {
        event.preventDefault();
        event.stopPropagation();
        state.suppressClick = false;
      }
    }, true);

    if (prevButton) { on(prevButton, 'click', previous); }
    if (nextButton) { on(nextButton, 'click', next); }
    dots.forEach(function (dot, index) {
      on(dot, 'click', function () { go(index); });
    });

    cards.forEach(function (card, index) {
      on(card, 'pointerenter', function () {
        state.hoverIndex = index;
        requestRender();
      });
    });

    on(window, 'resize', onResize);
    on(document, 'visibilitychange', onVisibilityChange);
    if (canvas) {
      on(canvas, 'webglcontextlost', disableWebGL);
    }

    measureTextHeights();
    state.renderedLayout = computeLayout(0, 0);
    updateUi(0);
    root.setAttribute('data-coverflow-ready', 'true');
    requestRender();
    scheduleAutoplay();

    if (canvas && !reduced) {
      createRenderer(root, stage, canvas, cards, state.metrics).then(function (renderer) {
        state.renderer = renderer;
        renderer.resize(state.metrics);
        root.classList.add('has-webgl');
        measureTextHeights();
        state.renderedLayout = computeLayout(state.index, 0);
        requestRender();
      }).catch(function (error) {
        state.renderer = null;
        root.setAttribute('data-webgl-error', error && error.message ? error.message : 'WebGL setup failed');
      });
    }

    root.upacCoverflow = {
      next: next,
      previous: previous,
      go: go,
      pause: stopAutoplay,
      resume: scheduleAutoplay,
      destroy: function () {
        stopAutoplay();
        if (state.raf) { window.cancelAnimationFrame(state.raf); }
        if (state.renderer) { state.renderer.destroy(); }
        listeners.forEach(function (listener) {
          listener.target.removeEventListener(listener.type, listener.handler, listener.options);
        });
        listeners.length = 0;
      }
    };
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      Array.prototype.forEach.call(document.querySelectorAll('[data-coverflow]'), initialise);
    });
  } else {
    Array.prototype.forEach.call(document.querySelectorAll('[data-coverflow]'), initialise);
  }
})();

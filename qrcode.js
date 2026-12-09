/**
 * CertiCheck – Self-Contained QR Code SVG Renderer
 * Standard QR Code Model 2 (Byte Mode, Error Correction Level M, Versions 1–10)
 * Generates crisp, scannable inline SVG QR codes offline without external dependencies.
 */
(function (global) {
  'use strict';

  var QRMode = { MODE_8BIT_BYTE: 4 };
  var QRErrorCorrectLevel = { L: 1, M: 0, Q: 3, H: 2 };

  // GF(256) lookup tables
  var EXP_TABLE = new Array(256);
  var LOG_TABLE = new Array(256);
  for (var i = 0; i < 8; i++) EXP_TABLE[i] = 1 << i;
  for (var i = 8; i < 256; i++) {
    EXP_TABLE[i] = EXP_TABLE[i - 4] ^ EXP_TABLE[i - 5] ^ EXP_TABLE[i - 6] ^ EXP_TABLE[i - 8];
  }
  for (var i = 0; i < 255; i++) {
    LOG_TABLE[EXP_TABLE[i]] = i;
  }

  function glog(n) {
    if (n < 1) throw new Error('glog(' + n + ')');
    return LOG_TABLE[n];
  }

  function gexp(n) {
    while (n < 0) n += 255;
    while (n >= 256) n -= 255;
    return EXP_TABLE[n];
  }

  function QRPolynomial(num, shift) {
    var offset = 0;
    while (offset < num.length && num[offset] === 0) offset++;
    this.num = new Array(num.length - offset + shift);
    for (var i = 0; i < num.length - offset; i++) {
      this.num[i] = num[i + offset];
    }
    for (var j = num.length - offset; j < this.num.length; j++) {
      this.num[j] = 0;
    }
  }
  QRPolynomial.prototype.get = function (index) { return this.num[index]; };
  QRPolynomial.prototype.getLength = function () { return this.num.length; };
  QRPolynomial.prototype.multiply = function (e) {
    var num = new Array(this.getLength() + e.getLength() - 1).fill(0);
    for (var i = 0; i < this.getLength(); i++) {
      for (var j = 0; j < e.getLength(); j++) {
        num[i + j] ^= gexp(glog(this.get(i)) + glog(e.get(j)));
      }
    }
    return new QRPolynomial(num, 0);
  };
  QRPolynomial.prototype.mod = function (e) {
    if (this.getLength() - e.getLength() < 0) return this;
    var ratio = glog(this.get(0)) - glog(e.get(0));
    var num = this.num.slice();
    for (var i = 0; i < e.getLength(); i++) {
      num[i] ^= gexp(glog(e.get(i)) + ratio);
    }
    return new QRPolynomial(num, 0).mod(e);
  };

  function getErrorCorrectPolynomial(errorCorrectLength) {
    var a = new QRPolynomial([1], 0);
    for (var i = 0; i < errorCorrectLength; i++) {
      a = a.multiply(new QRPolynomial([1, gexp(i)], 0));
    }
    return a;
  }

  // RS Block Table for Error Correction Level M (Versions 1..10)
  // Format per block group: [count, totalCount, dataCount]
  var RS_BLOCK_TABLE_M = {
    1:  [[1, 26, 16]],
    2:  [[1, 44, 28]],
    3:  [[1, 70, 44]],
    4:  [[2, 50, 32]],
    5:  [[2, 67, 43]],
    6:  [[4, 43, 27]],
    7:  [[4, 49, 31]],
    8:  [[2, 60, 38], [2, 61, 39]],
    9:  [[3, 58, 36], [2, 59, 37]],
    10: [[4, 69, 43], [1, 70, 44]]
  };

  var PATTERN_POSITION_TABLE = [
    [],
    [6, 18],
    [6, 22],
    [6, 26],
    [6, 30],
    [6, 34],
    [6, 22, 38],
    [6, 24, 42],
    [6, 26, 46],
    [6, 28, 50]
  ];

  var G15 = (1 << 10) | (1 << 8) | (1 << 5) | (1 << 4) | (1 << 2) | (1 << 1) | 1;
  var G18 = (1 << 12) | (1 << 11) | (1 << 10) | (1 << 9) | (1 << 8) | (1 << 5) | (1 << 2) | 1;
  var G15_MASK = (1 << 14) | (1 << 12) | (1 << 10) | (1 << 4) | (1 << 1);

  function getBCHDigit(data) {
    var digit = 0;
    while (data !== 0) { digit++; data >>>= 1; }
    return digit;
  }

  function getBCHTypeInfo(data) {
    var d = data << 10;
    while (getBCHDigit(d) - getBCHDigit(G15) >= 0) {
      d ^= (G15 << (getBCHDigit(d) - getBCHDigit(G15)));
    }
    return ((data << 10) | d) ^ G15_MASK;
  }

  function getBCHTypeNumber(data) {
    var d = data << 12;
    while (getBCHDigit(d) - getBCHDigit(G18) >= 0) {
      d ^= (G18 << (getBCHDigit(d) - getBCHDigit(G18)));
    }
    return (data << 12) | d;
  }

  function getMask(maskPattern, i, j) {
    switch (maskPattern) {
      case 0: return (i + j) % 2 === 0;
      case 1: return i % 2 === 0;
      case 2: return j % 3 === 0;
      case 3: return (i + j) % 3 === 0;
      case 4: return (Math.floor(i / 2) + Math.floor(j / 3)) % 2 === 0;
      case 5: return ((i * j) % 2) + ((i * j) % 3) === 0;
      case 6: return (((i * j) % 2) + ((i * j) % 3)) % 2 === 0;
      case 7: return (((i * j) % 3) + ((i + j) % 2)) % 2 === 0;
      default: return false;
    }
  }

  function QRBitBuffer() {
    this.buffer = [];
    this.length = 0;
  }
  QRBitBuffer.prototype.put = function (num, length) {
    for (var i = 0; i < length; i++) {
      this.putBit(((num >>> (length - i - 1)) & 1) === 1);
    }
  };
  QRBitBuffer.prototype.putBit = function (bit) {
    var bufIndex = Math.floor(this.length / 8);
    if (this.buffer.length <= bufIndex) this.buffer.push(0);
    if (bit) this.buffer[bufIndex] |= (0x80 >>> (this.length % 8));
    this.length++;
  };

  function getRSBlocks(typeNumber) {
    var groups = RS_BLOCK_TABLE_M[typeNumber];
    var list = [];
    for (var i = 0; i < groups.length; i++) {
      var count = groups[i][0];
      var totalCount = groups[i][1];
      var dataCount = groups[i][2];
      for (var j = 0; j < count; j++) {
        list.push({ totalCount: totalCount, dataCount: dataCount });
      }
    }
    return list;
  }

  function utf8Bytes(str) {
    var bytes = [];
    for (var i = 0; i < str.length; i++) {
      var code = str.charCodeAt(i);
      if (code < 0x80) {
        bytes.push(code);
      } else if (code < 0x800) {
        bytes.push(0xc0 | (code >> 6), 0x80 | (code & 0x3f));
      } else {
        bytes.push(0xe0 | (code >> 12), 0x80 | ((code >> 6) & 0x3f), 0x80 | (code & 0x3f));
      }
    }
    return bytes;
  }

  function chooseVersion(byteLen) {
    for (var v = 1; v <= 10; v++) {
      var rsBlocks = getRSBlocks(v);
      var totalData = 0;
      for (var i = 0; i < rsBlocks.length; i++) totalData += rsBlocks[i].dataCount;
      var headerBits = 4 + (v < 10 ? 8 : 16);
      if (headerBits + byteLen * 8 <= totalData * 8) return v;
    }
    return 10;
  }

  function createData(typeNumber, bytes) {
    var rsBlocks = getRSBlocks(typeNumber);
    var buffer = new QRBitBuffer();
    buffer.put(QRMode.MODE_8BIT_BYTE, 4);
    buffer.put(bytes.length, typeNumber < 10 ? 8 : 16);
    for (var i = 0; i < bytes.length; i++) {
      buffer.put(bytes[i], 8);
    }

    var totalDataCount = 0;
    for (var i = 0; i < rsBlocks.length; i++) totalDataCount += rsBlocks[i].dataCount;

    if (buffer.length + 4 <= totalDataCount * 8) buffer.put(0, 4);
    while (buffer.length % 8 !== 0) buffer.putBit(false);

    while (true) {
      if (buffer.length >= totalDataCount * 8) break;
      buffer.put(0xEC, 8);
      if (buffer.length >= totalDataCount * 8) break;
      buffer.put(0x11, 8);
    }

    var offset = 0;
    var maxDcCount = 0;
    var maxEcCount = 0;
    var dcdata = new Array(rsBlocks.length);
    var ecdata = new Array(rsBlocks.length);

    for (var r = 0; r < rsBlocks.length; r++) {
      var dcCount = rsBlocks[r].dataCount;
      var ecCount = rsBlocks[r].totalCount - dcCount;
      maxDcCount = Math.max(maxDcCount, dcCount);
      maxEcCount = Math.max(maxEcCount, ecCount);
      dcdata[r] = new Array(dcCount);
      for (var i = 0; i < dcCount; i++) {
        dcdata[r][i] = 0xff & buffer.buffer[i + offset];
      }
      offset += dcCount;

      var rsPoly = getErrorCorrectPolynomial(ecCount);
      var rawPoly = new QRPolynomial(dcdata[r], rsPoly.getLength() - 1);
      var modPoly = rawPoly.mod(rsPoly);
      ecdata[r] = new Array(rsPoly.getLength() - 1);
      for (var i = 0; i < ecdata[r].length; i++) {
        var modIndex = i + modPoly.getLength() - ecdata[r].length;
        ecdata[r][i] = (modIndex >= 0) ? modPoly.get(modIndex) : 0;
      }
    }

    var totalCodeCount = 0;
    for (var i = 0; i < rsBlocks.length; i++) totalCodeCount += rsBlocks[i].totalCount;
    var data = new Array(totalCodeCount);
    var index = 0;

    for (var i = 0; i < maxDcCount; i++) {
      for (var r = 0; r < rsBlocks.length; r++) {
        if (i < dcdata[r].length) data[index++] = dcdata[r][i];
      }
    }
    for (var i = 0; i < maxEcCount; i++) {
      for (var r = 0; r < rsBlocks.length; r++) {
        if (i < ecdata[r].length) data[index++] = ecdata[r][i];
      }
    }
    return data;
  }

  function buildMatrix(typeNumber, data, maskPattern) {
    var moduleCount = typeNumber * 4 + 17;
    var modules = new Array(moduleCount);
    for (var r = 0; r < moduleCount; r++) modules[r] = new Array(moduleCount).fill(null);

    function setupPositionProbePattern(row, col) {
      for (var r = -1; r <= 7; r++) {
        if (row + r <= -1 || moduleCount <= row + r) continue;
        for (var c = -1; c <= 7; c++) {
          if (col + c <= -1 || moduleCount <= col + c) continue;
          if ((0 <= r && r <= 6 && (c === 0 || c === 6)) ||
              (0 <= c && c <= 6 && (r === 0 || r === 6)) ||
              (2 <= r && r <= 4 && 2 <= c && c <= 4)) {
            modules[row + r][col + c] = true;
          } else {
            modules[row + r][col + c] = false;
          }
        }
      }
    }

    setupPositionProbePattern(0, 0);
    setupPositionProbePattern(moduleCount - 7, 0);
    setupPositionProbePattern(0, moduleCount - 7);

    // Timing patterns
    for (var r = 8; r < moduleCount - 8; r++) {
      if (modules[r][6] === null) modules[r][6] = (r % 2 === 0);
    }
    for (var c = 8; c < moduleCount - 8; c++) {
      if (modules[6][c] === null) modules[6][c] = (c % 2 === 0);
    }

    // Alignment patterns
    var pos = PATTERN_POSITION_TABLE[typeNumber - 1];
    for (var i = 0; i < pos.length; i++) {
      for (var j = 0; j < pos.length; j++) {
        var row = pos[i], col = pos[j];
        if (modules[row][col] !== null) continue;
        for (var r = -2; r <= 2; r++) {
          for (var c = -2; c <= 2; c++) {
            modules[row + r][col + c] = (r === -2 || r === 2 || c === -2 || c === 2 || (r === 0 && c === 0));
          }
        }
      }
    }

    // Type info (ECC M = 0)
    var bits = getBCHTypeInfo((QRErrorCorrectLevel.M << 3) | maskPattern);
    for (var i = 0; i < 15; i++) {
      var mod = ((bits >> i) & 1) === 1;
      if (i < 6) modules[i][8] = mod;
      else if (i < 8) modules[i + 1][8] = mod;
      else modules[moduleCount - 15 + i][8] = mod;

      if (i < 8) modules[8][moduleCount - i - 1] = mod;
      else if (i < 9) modules[8][15 - i - 1 + 1] = mod;
      else modules[8][15 - i - 1] = mod;
    }
    modules[moduleCount - 8][8] = true;

    // Version info if >= 7
    if (typeNumber >= 7) {
      var vbits = getBCHTypeNumber(typeNumber);
      for (var i = 0; i < 18; i++) {
        var vmod = ((vbits >> i) & 1) === 1;
        modules[Math.floor(i / 3)][i % 3 + moduleCount - 8 - 3] = vmod;
        modules[i % 3 + moduleCount - 8 - 3][Math.floor(i / 3)] = vmod;
      }
    }

    // Map data
    var inc = -1;
    var row = moduleCount - 1;
    var bitIndex = 7;
    var byteIndex = 0;
    for (var col = moduleCount - 1; col > 0; col -= 2) {
      if (col === 6) col--;
      while (true) {
        for (var c = 0; c < 2; c++) {
          if (modules[row][col - c] === null) {
            var dark = false;
            if (byteIndex < data.length) {
              dark = (((data[byteIndex] >>> bitIndex) & 1) === 1);
            }
            if (getMask(maskPattern, row, col - c)) dark = !dark;
            modules[row][col - c] = dark;
            bitIndex--;
            if (bitIndex === -1) { byteIndex++; bitIndex = 7; }
          }
        }
        row += inc;
        if (row < 0 || moduleCount <= row) {
          row -= inc;
          inc = -inc;
          break;
        }
      }
    }

    return modules;
  }

  function lostPoint(modules) {
    var mc = modules.length;
    var lp = 0;
    for (var r = 0; r < mc; r++) {
      for (var c = 0; c < mc; c++) {
        var sameCount = 0;
        var dark = modules[r][c];
        for (var dr = -1; dr <= 1; dr++) {
          if (r + dr < 0 || mc <= r + dr) continue;
          for (var dc = -1; dc <= 1; dc++) {
            if (c + dc < 0 || mc <= c + dc || (dr === 0 && dc === 0)) continue;
            if (dark === modules[r + dr][c + dc]) sameCount++;
          }
        }
        if (sameCount > 5) lp += (3 + sameCount - 5);
      }
    }
    for (var r = 0; r < mc - 1; r++) {
      for (var c = 0; c < mc - 1; c++) {
        var count = 0;
        if (modules[r][c]) count++;
        if (modules[r + 1][c]) count++;
        if (modules[r][c + 1]) count++;
        if (modules[r + 1][c + 1]) count++;
        if (count === 0 || count === 4) lp += 3;
      }
    }
    for (var r = 0; r < mc; r++) {
      for (var c = 0; c < mc - 6; c++) {
        if (modules[r][c] && !modules[r][c + 1] && modules[r][c + 2] && modules[r][c + 3] && modules[r][c + 4] && !modules[r][c + 5] && modules[r][c + 6]) {
          lp += 40;
        }
        if (modules[c][r] && !modules[c + 1][r] && modules[c + 2][r] && modules[c + 3][r] && modules[c + 4][r] && !modules[c + 5][r] && modules[c + 6][r]) {
          lp += 40;
        }
      }
    }
    var darkCount = 0;
    for (var r = 0; r < mc; r++) {
      for (var c = 0; c < mc; c++) if (modules[r][c]) darkCount++;
    }
    var ratio = Math.abs(100 * darkCount / mc / mc - 50) / 5;
    lp += ratio * 10;
    return lp;
  }

  function generateQRMatrix(text) {
    var bytes = utf8Bytes(text);
    var version = chooseVersion(bytes.length);
    var data = createData(version, bytes);
    var bestPattern = 0;
    var minLost = Infinity;
    var bestModules = null;
    for (var p = 0; p < 8; p++) {
      var mods = buildMatrix(version, data, p);
      var lp = lostPoint(mods);
      if (lp < minLost) {
        minLost = lp;
        bestPattern = p;
        bestModules = mods;
      }
    }
    return bestModules;
  }

  function renderQRCodeSVG(container, text, options) {
    if (!container) return;
    options = options || {};
    var size = options.size || 140;
    var fg = options.fg || '#061B2B';
    var bg = options.bg || '#FFFFFF';
    var modules = generateQRMatrix(text);
    var n = modules.length;
    var quiet = 2;
    var total = n + quiet * 2;

    var paths = [];
    for (var r = 0; r < n; r++) {
      for (var c = 0; c < n; c++) {
        if (modules[r][c]) {
          paths.push('M' + (c + quiet) + ',' + (r + quiet) + 'h1v1h-1z');
        }
      }
    }

    container.innerHTML =
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + total + ' ' + total + '" width="' + size + '" height="' + size + '" shape-rendering="crispEdges" role="img" aria-label="Certificate Verification QR Code">' +
      '<rect width="' + total + '" height="' + total + '" fill="' + bg + '"/>' +
      '<path d="' + paths.join('') + '" fill="' + fg + '"/>' +
      '</svg>';
  }

  global.CertiCheckQR = {
    render: renderQRCodeSVG,
    matrix: generateQRMatrix
  };

  // Auto-render any elements with [data-qr-url]
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-qr-url]').forEach(function (el) {
      var url = el.getAttribute('data-qr-url');
      var size = parseInt(el.getAttribute('data-qr-size') || '140', 10);
      if (url) {
        renderQRCodeSVG(el, url, { size: size });
      }
    });
  });
})(window);

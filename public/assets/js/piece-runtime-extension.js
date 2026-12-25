// Site-owned additions to the C2 piece renderer.
(function () {
  if (!window.c2 || !window.c2.Renderer) return;
  const prototype = window.c2.Renderer.prototype;
  if ('roundRect' in prototype) return;

  prototype.roundRect = function (x, y, width, height, radii) {
    if (!this._fill && !this._stroke) return;
    const context = this.context;
    context.beginPath();
    context.roundRect(x, y, width, height, radii);
    if (this._fill) context.fill();
    if (this._stroke) context.stroke();
  };
})();

/*
Tells the browser where to find the libraries that three.js imports.
Load it before three.js, as a normal script.
*/
const importMap = document.createElement("script");
importMap.type = "importmap";
importMap.textContent = JSON.stringify({
  imports: {
    three: "https://cdn.jsdelivr.net/npm/three@0.187.0/build/three.module.min.js",
    "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.187.0/examples/jsm/",
    "three-animation-pointer":
      "https://cdn.jsdelivr.net/npm/@needle-tools/three-animation-pointer@1.1.3/src/index.js",
  },
});
document.currentScript.after(importMap);

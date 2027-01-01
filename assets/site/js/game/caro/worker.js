'use strict';
const versions=new URLSearchParams(self.location.search);
importScripts('engine.js?v='+versions.get('engine'),'bot.js?v='+versions.get('bot'));
self.onmessage=({data})=>self.postMessage(self.CaroBot.choose(data.state,data.level,Math.random));

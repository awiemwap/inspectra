<div wire:ignore x-data="{
 map:null, marker:null, circle:null, message:'',
 async init(){
 try {
 if(!window.L){window.inspectraLeaflet ??= new Promise((resolve,reject)=>{const css=document.createElement('link');css.rel='stylesheet';css.href='https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';document.head.append(css);const js=document.createElement('script');js.src='https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';js.onload=resolve;js.onerror=reject;document.head.append(js);});await window.inspectraLeaflet;}
 const lat=this.$wire.get('data.latitude'),lng=this.$wire.get('data.longitude');const has=lat!==null&&lat!==''&&lat!==undefined&&lng!==null&&lng!==''&&lng!==undefined;
 this.map=L.map(this.$refs.map).setView(has?[Number(lat),Number(lng)]:[-7.816,112.011],has?17:12);
 L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap contributors'}).addTo(this.map);
 this.map.on('click',e=>this.pick(e.latlng.lat,e.latlng.lng));if(has)this.draw(Number(lat),Number(lng));
 this.$watch('$wire.data.latitude',()=>this.sync());this.$watch('$wire.data.longitude',()=>this.sync());this.$watch('$wire.data.radius_meters',()=>this.sync());
 }catch(e){this.message=@js(__('localization.map_unavailable'));}
 },
 sync(){const a=this.$wire.get('data.latitude'),b=this.$wire.get('data.longitude');if(this.map&&a!==null&&a!==''&&b!==null&&b!==''&&Number.isFinite(Number(a))&&Number.isFinite(Number(b))&&Math.abs(Number(a))<=90&&Math.abs(Number(b))<=180)this.draw(Number(a),Number(b));},
 draw(a,b){if(!this.map)return;const p=[a,b],r=Number(this.$wire.get('data.radius_meters'))||50;if(!this.marker){this.marker=L.marker(p,{draggable:true}).addTo(this.map);this.marker.on('dragend',()=>{const q=this.marker.getLatLng();this.pick(q.lat,q.lng);});this.circle=L.circle(p,{radius:r}).addTo(this.map);}else{this.marker.setLatLng(p);this.circle.setLatLng(p).setRadius(Math.max(1,Math.min(10000,r)));}},
 pick(a,b){this.$wire.set('data.latitude',a.toFixed(7),false);this.$wire.set('data.longitude',b.toFixed(7),false);this.draw(a,b);},
 locate(){if(!navigator.geolocation){this.message=@js(__('localization.geo_unavailable'));return;}navigator.geolocation.getCurrentPosition(p=>{this.pick(p.coords.latitude,p.coords.longitude);if(this.map)this.map.setView([p.coords.latitude,p.coords.longitude],17);this.message=@js(__('localization.gps_accuracy')) + ': '+Math.round(p.coords.accuracy)+' m';},e=>this.message=@js(__('localization.geo_error')),{enableHighAccuracy:true,maximumAge:0,timeout:15000});},
 destroy(){if(this.map)this.map.remove();}
 }">
 <div style="display:flex;gap:12px;margin-bottom:8px"><button type="button" x-on:click="locate()" class="fi-btn">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-management.use_current_location') }}</button><button type="button" x-on:click="sync();if(marker)map.setView(marker.getLatLng(),17)" class="fi-btn">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-management.center_on_coordinates') }}</button></div>
 <div x-ref="map" style="height:360px;width:100%;z-index:0;background:#e5e7eb"></div>
 <p x-text="message" role="status"></p><p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-management.click_map_or_drag_marker_coordinates_are_saved_only_when_the_form_is_saved_map_tiles_openstreetmap') }}</p>
</div>

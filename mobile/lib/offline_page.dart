import 'dart:async';
import 'package:flutter/material.dart';
import 'api.dart';
import 'checklist.dart';
import 'field_tools.dart';
import 'offline_client.dart';
import 'session.dart';
import 'l10n.dart';
import 'theme.dart';

class OfflineRecoveryPage extends StatefulWidget {
  final Session session;
  const OfflineRecoveryPage({super.key,required this.session});
  @override State<OfflineRecoveryPage> createState()=>_OfflineRecoveryPageState();
}
class _OfflineRecoveryPageState extends State<OfflineRecoveryPage>{
  late final OfflineClient client;
  @override void initState(){super.initState();client=OfflineClient(widget.session);unawaited(client.init());}
  @override void dispose(){client.dispose();super.dispose();}
  @override Widget build(BuildContext context)=>OfflinePage(client:client);
}
class OfflinePage extends StatefulWidget {
  final OfflineClient client;
  const OfflinePage({super.key,required this.client});
  @override State<OfflinePage> createState()=>_OfflinePageState();
}
class _OfflinePageState extends State<OfflinePage>{
  OfflineClient get c=>widget.client;
  bool busy=false;
  Object? error;
  Future<void> run(Future<void> Function() job)async{
    if(busy)return;setState((){busy=true;error=null;});
    try{await job();}catch(e){if(mounted)setState(()=>error=e);}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> chooseTask() async{
    final rows=<Json>[];
    for(final status in ['pending','in_progress']){
      final result=await c.session.api.request('GET','/tenants/'+c.tenant+'/tasks',query:{'status':status,'per_page':'100'});
      rows.addAll(objects(result['data']));
    }
    if(!mounted)return;
    final task=await showModalBottomSheet<Json>(context:context,isScrollControlled:true,builder:(d)=>SafeArea(child:SizedBox(height:MediaQuery.sizeOf(d).height*.75,child:Column(children:[
      Padding(padding:const EdgeInsets.all(16),child:Text(tr(d,'Pilih tugas yang akan disiapkan','Choose a task to prepare'),style:Theme.of(d).textTheme.titleLarge)),
      if(rows.isEmpty)Text(tr(d,'Tidak ada tugas aktif.','No active tasks.')),
      Expanded(child:ListView(children:rows.map((r){
        final a=r['asset'] is Map?object(r['asset']):<String,dynamic>{};
        return ListTile(leading:const Icon(Icons.assignment_outlined),title:Text(string(a['name'])),subtitle:Text(string(a['code'])+' · '+statusText(d,string(r['status']))),onTap:()=>Navigator.pop(d,r));
      }).toList())),
    ]))));
    if(task!=null)await c.prepare('inspection',taskId:id(task['id']));
  }
  String title(Json r){
    if(r['permit'] is Map){
      final p=object(r['permit']),s=object(p['snapshot']);
      return p['kind']=='patrol'?tr(context,'Patroli keselamatan','Safety patrol'):string(objects(s['checkpoints']).first['code'])+' · '+string(s['title']);
    }
    return r['state']=='receipt'?string(r['title']):tr(context,'Persiapan belum selesai','Preparation incomplete');
  }
  String stateLabel(Json r)=>switch(r['state']){
    'preparing'=>tr(context,'Siapkan ulang saat online','Retry preparation online'),
    'draft'=>tr(context,'Siap / draf lokal','Ready / local draft'),
    'queued'=>r['blocked']==true?tr(context,'Sinkronisasi ditolak; bukti tetap lokal','Sync rejected; evidence remains local'):tr(context,'Menunggu koneksi','Awaiting connection'),
    'receipt'=>switch(object(r['receipt'])['status']){
      'accepted'=>tr(context,'Bukti offline diterima','Offline evidence accepted'),
      'rejected'=>tr(context,'Bukti offline ditolak','Offline evidence rejected'),
      _=>tr(context,'Terkirim • menunggu review','Sent • pending review'),
    },_=>'—'};
  Future<void> discard(Json r)async{
    final yes=await showDialog<bool>(context:context,builder:(d)=>AlertDialog(title:Text(tr(d,'Hapus paket lokal?','Delete local package?')),
      content:Text(tr(d,'Bukti yang belum dikirim akan hilang dari perangkat.','Unsent evidence will be lost from this device.')),
      actions:[TextButton(onPressed:()=>Navigator.pop(d,false),child:Text(tr(d,'Batal','Cancel'))),FilledButton(onPressed:()=>Navigator.pop(d,true),child:Text(tr(d,'Hapus','Delete')))]));
    if(yes==true)await c.remove(string(r['key']));
  }
  @override Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(tr(context,'Mode offline','Offline mode'))),
    body:ListenableBuilder(listenable:c,builder:(context,_)=>ListView(padding:const EdgeInsets.all(16),children:[
      BluePanel(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
        const Icon(Icons.cloud_off,color:Colors.white,size:34),const SizedBox(height:8),
        Text(tr(context,'Tetap bekerja saat tanpa sinyal','Keep working without signal'),style:const TextStyle(color:Colors.white,fontWeight:FontWeight.bold,fontSize:22)),
        Text(tr(context,'Siapkan tugas dan rute sebelum turun ke basement. QR, foto dan waktu perangkat disimpan untuk review; GPS offline tidak disahkan.','Prepare tasks and routes before entering the basement. QR, photos and device time are saved for review; offline GPS is not verified.'),style:const TextStyle(color:Colors.white)),
      ])),
      const SizedBox(height:12),
      if(!c.loaded&&!c.storageFailed)const LinearProgressIndicator(),
      if(c.storageFailed)ErrorNotice(tr(context,'Penyimpanan terenkripsi gagal. Jangan tutup aplikasi sebelum data berhasil disimpan.','Encrypted storage failed. Do not close the app before saving succeeds.')),
      if(c.storageFailed&&c.loaded)TextButton(onPressed:busy?null:()=>run(c.retryStorage),child:Text(tr(context,'Coba simpan ulang','Retry saving'))),
      if(!c.online)Text(tr(context,'Sesi offline: sambungkan internet dan verifikasi sesi untuk mengirim.','Offline session: reconnect and verify your session to send.')),
      if(error!=null)ErrorNotice(message(context,error!),code:diagnosticCode(error!)),
      if(c.error!=null)ErrorNotice(message(context,c.error!),code:diagnosticCode(c.error!)),
      if(c.loaded&&c.online)...[
        FilledButton.icon(onPressed:busy||c.storageFailed?null:()=>run(chooseTask),icon:const Icon(Icons.assignment_outlined),label:Text(tr(context,'Unduh tugas APAR / aset','Prepare APAR / asset task'))),
        OutlinedButton.icon(onPressed:busy||c.storageFailed?null:()=>run(()=>c.prepare('patrol')),icon:const Icon(Icons.security),label:Text(tr(context,'Unduh rute patroli','Prepare patrol route'))),
        OutlinedButton.icon(onPressed:busy||c.syncing||c.storageFailed?null:()=>run(()=>c.sync(retry:true)),icon:const Icon(Icons.cloud_sync),label:Text(tr(context,'Sinkronkan sekarang','Sync now'))),
      ],
      if(c.syncing||busy)const LinearProgressIndicator(),
      SectionTitle(tr(context,'Paket & antrean','Packages & queue'),subtitle:c.unsynced.toString()+' '+tr(context,'belum tersinkron','not synced')),
      if(c.records.isEmpty&&c.loaded)Text(tr(context,'Belum ada paket yang disiapkan.','No prepared packages yet.')),
      for(final r in c.records.reversed)Card(child:ListTile(
        leading:IconTile(r['state']=='receipt'?Icons.cloud_done:Icons.cloud_off,color:r['state']=='receipt'?Corporate.green:Corporate.amber),
        title:Text(title(r)),subtitle:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
          Text(stateLabel(r)),
          if(r['permit'] is Map)Text(tr(context,'Berlaku hingga','Valid until')+': '+(DateTime.tryParse(string(object(r['permit'])['expires_at']))?.toLocal().toString()??'')),
          if(r['receipt'] is Map&&string(object(r['receipt'])['review_note']).isNotEmpty)Text(string(object(r['receipt'])['review_note'])),
          if(r['last_error']!=null)Text(string(r['last_error'])),
        ]),
        trailing:r['state']=='queued'&&(r['blocked']!=true||!c.online)?const Icon(Icons.schedule):
          IconButton(icon:const Icon(Icons.delete_outline),onPressed:busy||c.syncing?null:()=>run(()=>discard(r))),
        onTap:busy||c.storageFailed?null:()async{
          if(r['state']=='preparing'){await run(()=>c.resumePrepare(string(r['key'])));return;}
          if(r['state']=='draft'&&mounted)await Navigator.push(context,MaterialPageRoute(builder:(_)=>OfflineCapturePage(client:c,recordKey:string(r['key']))));
        },
      )),
    ])));
}

class OfflineCapturePage extends StatefulWidget {
  final OfflineClient client;final String recordKey;
  const OfflineCapturePage({super.key,required this.client,required this.recordKey});
  @override State<OfflineCapturePage> createState()=>_OfflineCapturePageState();
}
class _OfflineCapturePageState extends State<OfflineCapturePage>{
  OfflineClient get c=>widget.client;
  Json get r=>c.find(widget.recordKey)!;
  Json get permit=>object(r['permit']);
  Json get snapshot=>object(permit['snapshot']);
  List<Json> get points=>objects(snapshot['checkpoints']);
  List<Json> get checks=>objects(r['checks']);
  Json get answers=>object(r['answers']);
  bool get patrol=>permit['kind']=='patrol';
  bool busy=false;Object? error;
  Future<void> run(Future<void> Function() job)async{
    if(busy)return;setState((){busy=true;error=null;});
    try{await job();}catch(e){if(mounted)setState(()=>error=e);}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> begin()async=>c.replace({...r,'started_at':offlineNow()});
  Future<void> recordCheck() async{
    if(checks.length>=points.length)return;
    if(patrol&&checks.isNotEmpty&&DateTime.now().toUtc().difference(DateTime.parse(string(checks.last['captured_at']))).inSeconds<(snapshot['min_gap_seconds'] as num).toInt()){
      throw const ApiError(422,'patrol_too_fast');
    }
    final qr=await scanQr(context,c.session.api.base,cameraOnly:true);
    if(qr==null||!mounted)return;
    final captured=offlineNow();
    String? photo;
    if(snapshot['photo_required']==true){
      photo=await capturePhoto();if(photo==null)return;
    }else if(!patrol&&snapshot['photo_available']==true&&mounted){
      final take=await showDialog<bool>(context:context,builder:(d)=>AlertDialog(title:Text(tr(d,'Tambahkan foto bukti?','Add photo evidence?')),
        actions:[TextButton(onPressed:()=>Navigator.pop(d,false),child:Text(tr(d,'Lewati','Skip'))),FilledButton(onPressed:()=>Navigator.pop(d,true),child:Text(tr(d,'Kamera','Camera')))]));
      if(take==true){photo=await capturePhoto();if(photo==null)return;}
    }
    if(!mounted||!c.valid)return;
    // Persist the evidence before waiting for a location fix. If the app is
    // killed in the basement, absence of a GPS fix remains explicit.
    final position=checks.length;
    await c.replace({...r,'checks':[...checks,{'qr':qr,'captured_at':captured,'sample':null,if(photo!=null)'image':photo}]});
    Json? gps;
    try{gps=await currentSample(timeout:const Duration(seconds:5));}catch(_){/* Missing fix is a review flag, never a fabricated location. */}
    if(gps!=null&&mounted&&c.valid&&checks.length==position+1){
      final next=checks;next[position]={...next[position],'sample':gps};
      await c.replace({...r,'checks':next});
    }
  }
  Future<void> updateAnswer(String qid,dynamic value)async{
    try{await c.replace({...r,'answers':{...answers,qid:value}});}
    catch(e){if(mounted)setState(()=>error=e);}
  }
  Future<void> photoAnswer(Json q)async{
    final image=await capturePhoto();if(image!=null&&mounted)await updateAnswer(id(q['id']),image);
  }
  Future<void> finish()async{
    if(checks.length!=points.length)throw const ApiError(422,'patrol_incomplete');
    for(final q in objects(snapshot['questions'])){
      final v=answers[id(q['id'])];
      if(q['is_required']==true&&(v==null||(v is String&&v.trim().isEmpty)||(v is List&&v.isEmpty)))throw const ApiError(422,'validation_failed');
    }
    if(patrol){
      final elapsed=DateTime.now().toUtc().difference(DateTime.parse(string(r['started_at']))).inSeconds;
      final minimum=(snapshot['min_minutes'] as num).toInt()*60,maximum=(snapshot['max_minutes'] as num).toInt()*60;
      if(elapsed<minimum||elapsed>maximum)throw const ApiError(422,'offline_time_invalid');
      for(var i=1;i<checks.length;i++){
        final gap=DateTime.parse(string(checks[i]['captured_at'])).difference(DateTime.parse(string(checks[i-1]['captured_at']))).inSeconds;
        if(gap<(snapshot['min_gap_seconds'] as num).toInt())throw const ApiError(422,'offline_time_invalid');
      }
    }
    await c.flush();
    if(!mounted)return;
    final yes=await showDialog<bool>(context:context,builder:(d)=>AlertDialog(title:Text(tr(d,'Kirim bukti untuk review?','Queue evidence for review?')),
      content:Text(tr(d,'Data akan dikunci dan dikirim saat koneksi kembali. Ini bukan pemeriksaan atau patroli online terverifikasi.','Evidence will be locked and sent when connectivity returns. This is not a verified online inspection or patrol.')),
      actions:[TextButton(onPressed:()=>Navigator.pop(d,false),child:Text(tr(d,'Batal','Cancel'))),FilledButton(onPressed:()=>Navigator.pop(d,true),child:Text(tr(d,'Simpan & antrekan','Save & queue')))]));
    if(yes!=true)return;
    await c.queue(widget.recordKey);
    if(mounted)Navigator.pop(context);
  }
  @override Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(tr(context,'Bukti offline','Offline evidence'))),
    body:ListenableBuilder(listenable:c,builder:(context,_){
      final record=c.find(widget.recordKey);
      if(record==null||record['state']!='draft')return Center(child:Text(tr(context,'Bukti telah masuk antrean.','Evidence queued.')));
      final expired=DateTime.now().toUtc().isAfter(DateTime.parse(string(permit['expires_at'])));
      final started=r['started_at']!=null;
      return ListView(padding:const EdgeInsets.all(16),children:[
        Text(string(snapshot['title']),style:Theme.of(context).textTheme.headlineSmall),
        Text(tr(context,'Waktu perangkat & GPS belum diverifikasi.','Device time & GPS are unverified.')),
        if(expired)ErrorNotice(tr(context,'Paket kedaluwarsa; hubungi supervisor.','Package expired; contact your supervisor.')),
        if(error!=null)ErrorNotice(message(context,error!),code:diagnosticCode(error!)),
        if(c.storageFailed)ErrorNotice(tr(context,'Penyimpanan lokal bermasalah.','Local storage failed.')),
        if(busy)const LinearProgressIndicator(),
        if(!started)FilledButton.icon(onPressed:busy||expired?null:()=>run(begin),icon:const Icon(Icons.play_arrow),label:Text(tr(context,'Mulai pencatatan lokal','Start local recording'))),
        if(started)...[
          Text(tr(context,'Mulai (perangkat)','Start (device)')+': '+DateTime.parse(string(r['started_at'])).toLocal().toString()),
          if(patrol)Text(tr(context,'Durasi','Duration')+': '+string(snapshot['min_minutes'])+'–'+string(snapshot['max_minutes'])+' '+tr(context,'menit','minutes')+' · '+tr(context,'Jeda minimum','Minimum gap')+' '+string(snapshot['min_gap_seconds'])+' s'),
          for(final (i,p) in points.indexed)Card(child:ListTile(
            leading:Icon(i<checks.length?Icons.check_circle_outline:Icons.qr_code_scanner,color:i<checks.length?Corporate.green:Corporate.blue),
            title:Text((i+1).toString()+'. '+string(p['code'])+' · '+string(p['name'])),
            subtitle:Text(i<checks.length?(checks[i]['sample']==null?tr(context,'Tersimpan • GPS tidak tersedia','Saved • GPS unavailable'):tr(context,'Tersimpan • GPS belum diverifikasi','Saved • GPS unverified')):tr(context,'Belum dipindai','Not scanned')),
          )),
          if(checks.length<points.length)FilledButton.icon(onPressed:busy||expired?null:()=>run(recordCheck),icon:const Icon(Icons.qr_code_scanner),label:Text(tr(context,'Pindai checkpoint berikutnya','Scan next checkpoint'))),
          if(checks.isNotEmpty)TextButton.icon(onPressed:busy||expired?null:()=>run(()=>c.replace({...r,'checks':checks.take(checks.length-1).toList()})),icon:const Icon(Icons.undo),label:Text(tr(context,'Ulangi pemindaian terakhir','Redo last scan'))),
          for(final q in objects(snapshot['questions']))if(q['type']!='signature')
            QuestionTile(key:ValueKey(q['id']),question:q,value:q['type']=='photo'&&answers[id(q['id'])]!=null?{'sha256':'local'}:answers[id(q['id'])],
              enabled:!busy&&!expired,photoAllowed:snapshot['photo_available']==true,
              onChange:(v)=>unawaited(updateAnswer(id(q['id']),v)),onEvidence:()=>run(()=>photoAnswer(q)),onRemove:()=>unawaited(updateAnswer(id(q['id']),null))),
          FilledButton.icon(onPressed:busy||expired||c.storageFailed?null:()=>run(finish),icon:const Icon(Icons.cloud_upload),label:Text(tr(context,'Selesaikan & antrekan','Finish & queue'))),
        ]
      ]);
    }));
}

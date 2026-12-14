import 'dart:async';
import 'package:flutter/material.dart';
import 'api.dart';
import 'session.dart';
import 'l10n.dart';
import 'theme.dart';
import 'field_tools.dart';

class PatrolPage extends StatefulWidget {
  final Session session;
  const PatrolPage({super.key,required this.session});
  @override State<PatrolPage> createState()=>_PatrolPageState();
}
class _PatrolPageState extends State<PatrolPage>{
  List<Json> rows=[];
  Json? active;
  bool busy=false;
  Object? error;
  Mutation? pending;
  final clock=Stopwatch();
  DateTime? server;
  Timer? timer;
  String get path=>'${widget.session.tenantPath}/field/patrols';
  @override void initState(){super.initState();load();timer=Timer.periodic(const Duration(seconds:1),(_){if(mounted&&active!=null)setState((){});});}
  @override void dispose(){timer?.cancel();super.dispose();}
  DateTime? date(dynamic v)=>DateTime.tryParse(string(v))?.toUtc();
  DateTime? get authoritativeNow=>server?.add(clock.elapsed);
  void apply(Json? r){
    active=r!=null&&r['status']=='active'?r:null;
    server=date(r?['server_at']);clock..reset()..start();
  }
  Future<void> load() async {
    if(busy)return;setState((){busy=true;error=null;});
    try{
      final res=await widget.session.api.data('GET',path);
      final list=objects(res['patrols']);Json? r;
      for(final item in list){if(item['status']=='active'){r=item;break;}}
      if(mounted)setState((){rows=list;apply(r);});
    }catch(e){if(mounted)setState(()=>error=e);}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> send(Mutation m) async {
    pending=m;
    try{
      final response=await widget.session.api.request(m.method,m.path,encoded:m.encoded);
      var r=object(response['data']);
      if(response['replayed']==true){
        final latest=objects((await widget.session.api.data('GET',path))['patrols']);
        for(final item in latest){if(item['id']==r['id']){r=item;break;}}
      }
      if(!mounted)return;
      setState((){pending=null;rows=[r,...rows.where((old)=>old['id']!=r['id'])];apply(r);});
    }on ApiError catch(e){
      if(!e.uncertain)pending=null;
      rethrow;
    }
  }
  Future<void> action(Future<void> Function() task) async {
    if(busy)return;
    setState((){busy=true;error=null;});
    try{await task();}catch(e){if(mounted)setState(()=>error=e);}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> start()=>action(()=>send(Mutation('POST',path,{})));
  Future<void> finish()=>action(()=>send(Mutation('POST','$path/${id(active!['id'])}/finish',{})));
  Future<void> cancel()=>action(() async {
    final yes=await showDialog<bool>(context:context,builder:(c)=>AlertDialog(title:Text(tr(c,'Batalkan patroli?','Cancel patrol?')),
      content:Text(tr(c,'Checkpoint yang sudah tercatat tetap disimpan.','Recorded checkpoints will be retained.')),
      actions:[TextButton(onPressed:()=>Navigator.pop(c,false),child:Text(tr(c,'Kembali','Back'))),FilledButton(onPressed:()=>Navigator.pop(c,true),child:Text(tr(c,'Batalkan','Cancel')))]));
    if(yes!=true||!mounted)return;
    final r=await widget.session.api.data('POST','$path/${id(active!['id'])}/cancel',body:{});
    if(mounted)setState((){rows=[r,...rows.where((old)=>old['id']!=r['id'])];apply(null);});
  });
  Future<void> check()=>action(() async {
    final r=active!,routeId=id(r['id']);final position=r['position'];
    final qr=await scanQr(context,widget.session.api.base,cameraOnly:true);
    if(qr==null||!mounted)return;
    final challenge=await widget.session.api.data('POST','$path/$routeId/challenge',body:{});
    if(challenge['position']!=position)throw const ApiError(409,'patrol_wrong_checkpoint');
    String? photo;
    if(r['photo_required']==true){photo=await capturePhoto();if(photo==null||!mounted)return;}
    final sample=await currentSample();
    if(!mounted)return;
    await send(Mutation('POST','$path/$routeId/check',{'position':position,'challenge':string(challenge['challenge']),'qr':qr,'sample':sample,if(photo!=null)'image':photo}));
  });
  String remaining(dynamic end){
    final until=date(end),now=authoritativeNow;if(until==null||now==null)return '—';
    final sec=until.difference(now).inSeconds.clamp(0,999999).toInt();
    return '${sec~/3600}:${((sec%3600)~/60).toString().padLeft(2,'0')}:${(sec%60).toString().padLeft(2,'0')}';
  }
  @override Widget build(BuildContext context){
    final r=active,checkpoints=r==null?<Json>[]:objects(r['checkpoints']);
    final position=r==null?0:(r['position'] as num).toInt();
    final expired=r!=null&&remaining(r['deadline_at'])=='0:00:00';
    final disabled=busy||pending!=null;
    return Scaffold(appBar:AppBar(title:Text(tr(context,'Patroli keselamatan','Safety patrol'))),
      body:RefreshIndicator(onRefresh:load,child:ListView(padding:const EdgeInsets.all(16),physics:const AlwaysScrollableScrollPhysics(),children:[
        BluePanel(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
          Row(children:[const Icon(Icons.security,color:Colors.white,size:32),const SizedBox(width:10),Expanded(child:Text(tr(context,'Patroli terverifikasi','Verified patrol'),style:const TextStyle(color:Colors.white,fontSize:21,fontWeight:FontWeight.w800)))]),
          const SizedBox(height:10),Text(tr(context,'Pindai checkpoint berurutan di lokasi. Waktu dan GPS diperiksa server.','Scan ordered checkpoints on site. Server checks time and GPS.'),style:const TextStyle(color:Colors.white)),
          if(r!=null)...[const SizedBox(height:12),Text('${tr(context,'Sisa batas waktu','Time remaining')}  ${remaining(r['deadline_at'])}',style:const TextStyle(color:Colors.white,fontSize:20,fontWeight:FontWeight.w800)),
            Text('${tr(context,'Boleh selesai dalam','Earliest finish in')}  ${remaining(r['earliest_finish_at'])}',style:const TextStyle(color:Colors.white))],
        ])),
        if(busy)const LinearProgressIndicator(),
        if(error!=null)Padding(padding:const EdgeInsets.symmetric(vertical:10),child:ErrorNotice(message(context,error!),code:diagnosticCode(error!))),
        if(pending!=null)Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(children:[
          Text(tr(context,'Status pengiriman belum pasti. Ulangi permintaan yang sama atau muat ulang status server.','Delivery uncertain. Retry the same request or reload server status.')),
          FilledButton.icon(onPressed:busy?null:()=>action(()=>send(pending!)),icon:const Icon(Icons.refresh),label:Text(tr(context,'Kirim ulang','Retry exact request'))),
          TextButton(onPressed:busy?null:(){setState(()=>pending=null);load();},child:Text(tr(context,'Muat status server','Reload server state'))),
        ]))),
        if(r==null)...[
          const SizedBox(height:12),FilledButton.icon(onPressed:disabled?null:start,icon:const Icon(Icons.play_circle_outline),label:Text(tr(context,'Mulai patroli','Start patrol'))),
        ]else...[
          const SizedBox(height:14),Text('${tr(context,'Checkpoint','Checkpoints')} $position / ${checkpoints.length}',style:Theme.of(context).textTheme.titleLarge),
          const SizedBox(height:6),LinearProgressIndicator(value:checkpoints.isEmpty?0:position/checkpoints.length),
          for(var i=0;i<checkpoints.length;i++)Card(child:ListTile(
            leading:Icon(i<position?Icons.check_circle:i==position?Icons.location_on:Icons.lock_outline,color:i<position?Corporate.green:Corporate.blue),
            title:Text(string(checkpoints[i]['name'])),subtitle:Text(string(checkpoints[i]['code'])),
            trailing:i==position?const Icon(Icons.chevron_right):null)),
          if(r['photo_required']==true)Text(tr(context,'Foto kamera wajib pada tiap checkpoint (maks. 100 KB).','Camera photo required at each checkpoint (max 100 KB).')),
          if(expired)Text(tr(context,'Batas waktu habis. Muat status untuk memulai patroli baru.','Deadline elapsed. Reload to start another patrol.')),
          const SizedBox(height:10),
          if(position<checkpoints.length)FilledButton.icon(onPressed:disabled||expired?null:check,icon:const Icon(Icons.qr_code_scanner),label:Text(tr(context,'Pindai checkpoint berikutnya','Scan next checkpoint')))
          else FilledButton.icon(onPressed:disabled||expired||remaining(r['earliest_finish_at'])!='0:00:00'?null:finish,icon:const Icon(Icons.flag),label:Text(tr(context,'Selesaikan patroli','Finish patrol'))),
          OutlinedButton.icon(onPressed:disabled?null:cancel,icon:const Icon(Icons.cancel_outlined),label:Text(tr(context,'Batalkan patroli','Cancel patrol'))),
        ],
        SectionTitle(tr(context,'Riwayat saya','My history')),
        for(final item in rows.where((item)=>item['status']!='active'))Card(child:ListTile(
          leading:Icon(item['status']=='completed'?Icons.check_circle_outline:Icons.history,color:Corporate.blue),
          title:Text(string(item['status'])=='completed'?tr(context,'Selesai','Completed'):string(item['status'])=='expired'?tr(context,'Kedaluwarsa','Expired'):tr(context,'Dibatalkan','Cancelled')),
          subtitle:Text('${date(item['started_at'])?.toLocal().toString().split('.').first??''} · ${item['position']} checkpoint'))),
        TextButton.icon(onPressed:disabled?null:load,icon:const Icon(Icons.refresh),label:Text(tr(context,'Muat ulang','Refresh'))),
      ])));
  }
}

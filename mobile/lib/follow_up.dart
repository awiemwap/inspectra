import 'package:flutter/material.dart';
import 'api.dart';
import 'session.dart';
import 'l10n.dart';
import 'theme.dart';
import 'asset_profile.dart';

String followUpStatus(BuildContext context, Json row) => row['status']=='closed'
    ? tr(context,'Ditindaklanjuti','Followed up')
    : tr(context,'Perlu perbaikan','Needs repair');

class FollowUpPage extends StatefulWidget {
  final Session session;
  const FollowUpPage({super.key,required this.session});
  @override State<FollowUpPage> createState()=>_FollowUpPageState();
}
class _FollowUpPageState extends State<FollowUpPage>{
  List<Json> rows=[];
  bool busy=false,more=false;
  int page=1;
  String status='open';
  Object? error;
  @override void initState(){super.initState();load();}
  Future<void> load({bool append=false}) async {
    if(busy)return;
    final next=append?page+1:1;
    setState((){busy=true;error=null;if(!append){rows=[];more=false;page=1;}});
    try {
      final r=await widget.session.api.request('GET',widget.session.tenantPath+'/follow-ups',
        query:{'page':'$next','per_page':'25','status':status});
      if(mounted)setState((){rows=[...rows,...objects(r['data'])];page=next;more=object(r['meta'])['has_more']==true;});
    } catch(e){if(mounted)setState(()=>error=e);}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> detail(Json row) async {
    await Navigator.push(context,MaterialPageRoute(builder:(_)=>FollowUpDetail(session:widget.session,findingId:id(row['id']))));
    if(mounted&&widget.session.profile!=null)await load();
  }
  @override Widget build(BuildContext context)=>RefreshIndicator(onRefresh:()=>load(),child:ListView(
    physics:const AlwaysScrollableScrollPhysics(),padding:const EdgeInsets.all(16),children:[
      BluePanel(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
        Text(tr(context,'Tindak lanjut inspeksi','Inspection follow-up'),style:const TextStyle(color:Colors.white,fontSize:23,fontWeight:FontWeight.w800)),
        const SizedBox(height:8),
        Text(tr(context,'Anomali dari inspeksi yang telah disetujui.','Anomalies from approved inspections.'),style:const TextStyle(color:Colors.white)),
      ])),
      const SizedBox(height:16),
      SegmentedButton<String>(segments:[
        ButtonSegment(value:'open',label:Text(tr(context,'Terbuka','Open'))),
        ButtonSegment(value:'closed',label:Text(tr(context,'Selesai','Closed'))),
      ],selected:{status},onSelectionChanged:busy?null:(values){setState(()=>status=values.first);load();}),
      const SizedBox(height:12),
      if(busy)const LinearProgressIndicator(),
      if(error!=null)Card(child:ListTile(title:Text(message(context,error!)),trailing:IconButton(onPressed:busy?null:()=>load(),icon:const Icon(Icons.refresh)))),
      if(!busy&&error==null&&rows.isEmpty)Center(child:Padding(padding:const EdgeInsets.all(24),child:Text(tr(context,'Tidak ada anomali.','No anomalies.')))),
      for(final row in rows)Card(child:ListTile(
        leading:IconTile(row['status']=='closed'?Icons.check_circle_outline:Icons.warning_amber_rounded,color:row['status']=='closed'?Corporate.green:Corporate.amber),
        title:Text(string(row['asset_name'])),
        subtitle:Text(string(row['asset_code'])+' · '+string(row['question'])+'\n'+followUpStatus(context,row)),
        trailing:const Icon(Icons.chevron_right),onTap:()=>detail(row))),
      if(more)OutlinedButton(onPressed:busy?null:()=>load(append:true),child:Text(tr(context,'Muat lagi','Load more'))),
    ]));
}

class FollowUpDetail extends StatefulWidget {
  final Session session;final String findingId;
  const FollowUpDetail({super.key,required this.session,required this.findingId});
  @override State<FollowUpDetail> createState()=>_FollowUpDetailState();
}
class _FollowUpDetailState extends State<FollowUpDetail>{
  Json? data;
  Object? error;
  bool busy=false;
  Mutation? pending;
  String get path=>widget.session.tenantPath+'/follow-ups/'+widget.findingId;
  @override void initState(){super.initState();load();}
  Future<void> load() async {
    if(busy)return;
    setState((){busy=true;error=null;});
    try{final r=await widget.session.api.data('GET',path);if(mounted)setState(()=>data=r);}
    catch(e){if(mounted)setState(()=>error=e);}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> send() async {
    if(busy||pending==null)return;
    setState((){busy=true;error=null;});
    try {
      await widget.session.api.mutate(pending!);
      if(mounted){setState(()=>pending=null);}
    } catch(e){if(mounted)setState(()=>error=e);}
    finally{if(mounted)setState(()=>busy=false);}
    if(mounted&&pending==null&&widget.session.profile!=null)await load();
  }
  Future<void> action(bool recheck) async {
    if(busy||pending!=null)return;
    List<Json> inspectors=[];
    if(recheck){
      setState(()=>busy=true);
      try{inspectors=objects((await widget.session.api.request('GET',widget.session.tenantPath+'/follow-ups/inspectors'))['data']);}
      catch(e){if(mounted)setState(()=>error=e);return;}
      finally{if(mounted)setState(()=>busy=false);}
    }
    if(!mounted)return;
    int? selected;
    String note='';
    final key=GlobalKey<FormState>();
    final payload=await showDialog<Json>(context:context,builder:(c)=>StatefulBuilder(builder:(c,update)=>AlertDialog(
      title:Text(recheck?tr(c,'Tugaskan inspeksi ulang','Assign reinspection'):tr(c,'Tandai sudah diperbaiki','Mark repaired')),
      content:Form(key:key,child:SingleChildScrollView(child:Column(mainAxisSize:MainAxisSize.min,children:[
        Text(recheck?tr(c,'Tugas baru wajib diperiksa dan disetujui.','New task requires inspection and approval.'):tr(c,'Catatan perbaikan tidak mengubah hasil pemeriksaan awal.','Repair note does not change the original result.')),
        if(recheck)DropdownButtonFormField<int>(
          initialValue:selected,isExpanded:true,decoration:InputDecoration(labelText:tr(c,'Petugas','Inspector')),
          items:inspectors.where((r)=>r['id'] is int).map((r)=>DropdownMenuItem<int>(value:r['id'] as int,child:Text(string(r['name']),overflow:TextOverflow.ellipsis))).toList(),
          onChanged:(v)=>update(()=>selected=v),validator:(v)=>v==null?tr(c,'Pilih petugas','Choose inspector'):null),
        TextFormField(onChanged:(v)=>note=v,maxLength:2000,maxLines:3,
          decoration:InputDecoration(labelText:tr(c,'Catatan wajib','Required note')),
          validator:(v)=>v==null||v.trim().isEmpty?tr(c,'Wajib diisi','Required'):null),
      ]))),
      actions:[TextButton(onPressed:()=>Navigator.pop(c),child:Text(tr(c,'Batal','Cancel'))),
        FilledButton(onPressed:(){if(key.currentState!.validate())Navigator.pop(c,{'note':note.trim(),if(recheck)'inspector_id':selected});},child:Text(tr(c,'Simpan','Save')))],
    )));
    if(!mounted||payload==null)return;
    setState(()=>pending=Mutation('POST',path+(recheck?'/reinspect':'/repair'),payload));
    await send();
  }
  @override Widget build(BuildContext context){
    final r=data;
    return Scaffold(appBar:AppBar(title:Text(tr(context,'Rincian anomali','Anomaly details')),actions:[
      IconButton(onPressed:busy||pending!=null?null:load,icon:const Icon(Icons.refresh)),
    ]),body:SafeArea(child:ListView(padding:const EdgeInsets.all(16),children:[
      if(busy)const LinearProgressIndicator(),
      if(error!=null)Card(child:Padding(padding:const EdgeInsets.all(12),child:Text(message(context,error!)))),
      if(pending!=null)...[
        Text(tr(context,'Konfirmasi belum diperoleh. Coba kirim ulang permintaan yang sama, atau muat status sebelum tindakan baru.','Confirmation not received. Retry the identical request, or reload status before a new action.')),
        FilledButton(onPressed:busy?null:send,child:Text(tr(context,'Kirim ulang','Retry'))),
        TextButton(onPressed:busy?null:(){setState(()=>pending=null);load();},child:Text(tr(context,'Muat status','Reload status'))),
      ],
      if(r!=null)...[
        BluePanel(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
          Text(string(r['asset_name']),style:const TextStyle(color:Colors.white,fontSize:23,fontWeight:FontWeight.w800)),
          Text(string(r['asset_code']),style:const TextStyle(color:Colors.white)),
          const SizedBox(height:8),Text(followUpStatus(context,r),style:const TextStyle(color:Colors.white,fontWeight:FontWeight.bold)),
        ])),
        Card(child:Column(children:[
          ListTile(title:Text(tr(context,'Butir pemeriksaan','Inspection item')),subtitle:Text(string(r['question']))),
          ListTile(title:Text(tr(context,'Hasil asli','Original result')),subtitle:Text(string(r['actual']))),
          ListTile(title:Text(tr(context,'Ditemukan (UTC)','Detected (UTC)')),subtitle:Text(string(r['opened_at']))),
          if(r['resolution_method']!=null)ListTile(title:Text(tr(context,'Metode','Method')),subtitle:Text(r['resolution_method']=='manual'?tr(context,'Perbaikan tercatat','Repair recorded'):tr(context,'Inspeksi ulang disetujui','Approved reinspection'))),
          if(r['resolution_note']!=null)ListTile(title:Text(tr(context,'Catatan perbaikan','Repair note')),subtitle:Text(string(r['resolution_note']))),
          if(r['resolved_at']!=null)ListTile(title:Text(tr(context,'Ditindaklanjuti (UTC)','Followed up (UTC)')),subtitle:Text(string(r['resolved_at']))),
          if(r['recheck_status']!=null)ListTile(title:Text(tr(context,'Status inspeksi ulang','Reinspection status')),subtitle:Text(statusText(context,string(r['recheck_status'])))),
        ])),
        OutlinedButton.icon(onPressed:busy?null:()=>Navigator.push(context,MaterialPageRoute(builder:(_)=>AssetProfilePage(session:widget.session,assetId:id(r['asset_id'])))),icon:const Icon(Icons.history),label:Text(tr(context,'Profil dan riwayat aset','Asset profile and history'))),
        if(r['can_repair']==true)FilledButton.icon(onPressed:busy||pending!=null?null:()=>action(false),icon:const Icon(Icons.build_circle_outlined),label:Text(tr(context,'Tandai diperbaiki','Mark repaired'))),
        if(r['can_reinspect']==true)OutlinedButton.icon(onPressed:busy||pending!=null?null:()=>action(true),icon:const Icon(Icons.refresh),label:Text(tr(context,'Tugaskan inspeksi ulang','Assign reinspection'))),
      ],
    ])));
  }
}

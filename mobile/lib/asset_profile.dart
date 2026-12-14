import 'package:flutter/material.dart';
import 'api.dart';
import 'session.dart';
import 'l10n.dart';
import 'theme.dart';

class AssetProfileRepository {
  final Session session;
  AssetProfileRepository(this.session);
  Future<Json> load(String assetId,{int page=1}) async {
    final result=object((await session.api.request('GET',
      session.tenantPath+'/assets/'+id(assetId)+'/inspection-profile',query:{'page':'$page'}))['data']);
    if(id(result['id'])!=assetId || result['page']!=page ||
        result['history_available'] is! bool || result['has_more'] is! bool ||
        result['limited'] is! bool)throw const ApiError(0,'invalid_response');
    objects(result['attributes']);objects(result['history']);
    return result;
  }
}

/// Read-only asset details; does not start, assign, approve or submit an inspection.
class AssetProfilePage extends StatefulWidget {
  final Session session;
  final String assetId;
  final bool showTaskReturn;
  const AssetProfilePage({super.key,required this.session,required this.assetId,this.showTaskReturn=false});
  @override State<AssetProfilePage> createState()=>_AssetProfilePageState();
}
class _AssetProfilePageState extends State<AssetProfilePage> {
  late final repo=AssetProfileRepository(widget.session);
  Json? profile;
  List<Json> history=[];
  Object? error;
  bool busy=false;
  int page=1;
  @override void initState(){super.initState();load();}
  Future<void> load({bool append=false}) async {
    if(busy||widget.session.profile==null)return;
    final next=append?page+1:1;
    setState((){busy=true;error=null;if(!append){profile=null;history=[];page=1;}});
    try{
      final result=await repo.load(widget.assetId,page:next);
      if(!mounted||widget.session.profile==null)return;
      // A changed plan or a different reporting period invalidates earlier pages.
      final samePeriod=append && result['history_available']==true &&
          profile?['from']==result['from'] && profile?['through']==result['through'];
      if(append&&!samePeriod){
        setState((){profile=null;history=[];page=1;error=const ApiError(0,'invalid_response');});
      }else{
        setState((){profile=result;history=[if(append)...history,...objects(result['history'])];page=next;});
      }
    }catch(e){if(mounted)setState((){profile=null;history=[];page=1;error=e;});}
    finally{if(mounted)setState(()=>busy=false);}
  }
  String date(dynamic raw){
    final s=string(raw);
    final d=DateTime.tryParse(s);
    return d==null?tr(context,'Belum dicatat','Not recorded'):MaterialLocalizations.of(context).formatMediumDate(d);
  }
  StatusPill expiry(Json r){
    switch(r['expiry_status']){
      case 'expired':return StatusPill(tr(context,'Kedaluwarsa','Expired'),color:Corporate.red,icon:Icons.event_busy);
      case 'due_soon':return StatusPill(tr(context,'Jatuh tempo dalam 30 hari','Due within 30 days'),color:Corporate.amber,icon:Icons.schedule);
      case 'valid_date':return StatusPill(tr(context,'Tanggal belum terlewati','Date not passed'),color:Corporate.green,icon:Icons.event_available);
      case 'conflict':return StatusPill(tr(context,'Tanggal berbeda • periksa data aset','Conflicting dates • check asset data'),color:Corporate.amber,icon:Icons.warning_amber);
      default:return StatusPill(tr(context,'Belum dicatat','Not recorded'),color:Corporate.muted);
    }
  }
  StatusPill result(Json r){
    switch(r['result']){
      case 'no_failed':return StatusPill(tr(context,'Tidak ada item gagal','No failed items'),color:Corporate.green,icon:Icons.check_circle_outline);
      case 'attention':return StatusPill(tr(context,'Perlu perhatian','Needs attention'),color:Corporate.red,icon:Icons.warning_amber);
      case 'not_scored':return StatusPill(tr(context,'Tanpa penilaian','Not scored'),color:Corporate.muted);
      default:return StatusPill(tr(context,'Hasil tidak tersedia','Result unavailable'),color:Corporate.muted);
    }
  }
  String attributeValue(Json a){
    final v=a['value'];
    final value=v is bool?(v?tr(context,'Ya','Yes'):tr(context,'Tidak','No')):string(v);
    return [value,if(string(a['unit']).isNotEmpty)string(a['unit'])].join(' ');
  }
  Widget field(String label,dynamic value,IconData icon)=>ListTile(
    leading:IconTile(icon,size:38),title:Text(label,style:const TextStyle(fontSize:12,color:Corporate.muted)),
    subtitle:Text(string(value).isEmpty?'—':string(value),style:const TextStyle(fontWeight:FontWeight.w700,color:Corporate.ink)));
  @override Widget build(BuildContext context){
    final r=profile;
    return Scaffold(appBar:AppBar(title:Text(tr(context,'Detail aset','Asset details')),
      actions:[IconButton(onPressed:busy?null:()=>load(),icon:const Icon(Icons.refresh),tooltip:tr(context,'Muat ulang','Refresh'))]),
      body:SafeArea(child:RefreshIndicator(onRefresh:()=>load(),child:ListView(
        physics:const AlwaysScrollableScrollPhysics(),padding:const EdgeInsets.all(16),children:[
          if(busy)const LinearProgressIndicator(),
          if(error!=null)...[
            ErrorNotice(error is ApiError && (error as ApiError).status==404?
              tr(context,'Aset tidak tersedia atau backend belum mendukung detail ini.','Asset unavailable or backend does not yet support this profile.'):
              message(context,error!),code:diagnosticCode(error!)),
            TextButton.icon(onPressed:busy?null:()=>load(),icon:const Icon(Icons.refresh),label:Text(tr(context,'Coba lagi','Retry'))),
          ],
          if(r!=null)...[
            BluePanel(child:Row(children:[
              Icon(widget.showTaskReturn?Icons.fire_extinguisher:Icons.inventory_2_outlined,size:46,color:Colors.white),const SizedBox(width:14),
              Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                Text(string(r['company']),style:const TextStyle(color:Colors.white70)),
                Text(string(r['name']),style:const TextStyle(color:Colors.white,fontSize:23,fontWeight:FontWeight.w800)),
                Text(string(r['code']),style:const TextStyle(color:Colors.white70,fontWeight:FontWeight.w600)),
              ])),
            ])),
            SectionTitle(tr(context,'Masa berlaku','Expiry')),
            Card(child:Padding(padding:const EdgeInsets.all(16),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
              Text(tr(context,'Tanggal kedaluwarsa','Expiry date'),style:const TextStyle(color:Corporate.muted)),
              const SizedBox(height:6),
              if(r['expiry_date']!=null)Text(date(r['expiry_date']),style:const TextStyle(fontSize:22,fontWeight:FontWeight.bold)),
              const SizedBox(height:6),expiry(r),
              const SizedBox(height:8),Text(tr(context,'Berdasarkan tanggal pada data aset, bukan jaminan kelayakan.','Based on the asset record date, not a fitness guarantee.'),style:const TextStyle(fontSize:12,color:Corporate.muted)),
            ]))),
            SectionTitle(tr(context,'Informasi aset','Asset information')),
            Card(child:Column(children:[
              field(tr(context,'Jenis aset','Asset type'),r['type'],Icons.category_outlined),
              field(tr(context,'Kategori','Category'),r['category'],Icons.label_outline),
              field(tr(context,'Nomor seri','Serial number'),r['serial_number'],Icons.tag),
              field(tr(context,'Cabang / lokasi','Site'),r['site'],Icons.place_outlined),
              field(tr(context,'Gedung','Building'),r['building'],Icons.business),
              field(tr(context,'Lantai','Floor'),r['floor'],Icons.layers_outlined),
              field(tr(context,'Area','Area'),r['area'],Icons.room_outlined),
              for(final a in objects(r['attributes']))field(string(a['label']),attributeValue(a),Icons.info_outline),
            ])),
            SectionTitle(tr(context,'Riwayat inspeksi 1 tahun','One-year inspection history'),
              subtitle:date(r['from'])+' – '+date(r['through'])),
            if(r['history_available']!=true)
              Card(child:Padding(padding:const EdgeInsets.all(16),child:Text(tr(context,'Riwayat tidak tersedia pada paket langganan saat ini.','History is unavailable on the current subscription.'))))
            else...[
              if(history.isEmpty&&!busy)Card(child:Padding(padding:const EdgeInsets.all(16),child:Text(tr(context,'Belum ada inspeksi yang disetujui dalam periode ini.','No approved inspections in this period.')))),
              for(final row in history)Card(child:Padding(padding:const EdgeInsets.all(14),child:Row(crossAxisAlignment:CrossAxisAlignment.start,children:[
                const IconTile(Icons.fact_check_outlined,size:40),const SizedBox(width:12),
                Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                  Text(date(row['date']),style:const TextStyle(fontWeight:FontWeight.bold,fontSize:16)),
                  const SizedBox(height:4),Text(tr(context,'Disetujui','Approved')+': '+date(row['reviewed']),style:const TextStyle(fontSize:12,color:Corporate.muted)),
                  const SizedBox(height:8),result(row),
                  if(row['pass']!=null)...[const SizedBox(height:8),Wrap(spacing:12,runSpacing:4,children:[
                    Text(tr(context,'Lulus','Pass')+': '+string(row['pass']),style:const TextStyle(color:Corporate.green)),
                    Text(tr(context,'Gagal','Fail')+': '+string(row['fail']),style:const TextStyle(color:Corporate.red)),
                    Text('N/A: '+string(row['na']),style:const TextStyle(color:Corporate.muted)),
                  ])],
                ])),
              ]))),
              if(r['has_more']==true)OutlinedButton.icon(onPressed:busy?null:()=>load(append:true),icon:const Icon(Icons.expand_more),label:Text(tr(context,'Muat riwayat lainnya','Load more history'))),
              if(r['limited']==true)Text(tr(context,'Batas riwayat tercapai.','History limit reached.')),
              const SizedBox(height:6),Text(tr(context,'Hanya hasil inspeksi yang telah disetujui. Persetujuan bukan jaminan kondisi atau kelayakan aset saat ini.','Only approved inspections. Approval is not a guarantee of current asset condition or fitness.'),style:const TextStyle(color:Corporate.muted,fontSize:12)),
            ],
          ],
          if(widget.showTaskReturn)...[
            const SizedBox(height:14),FilledButton.icon(onPressed:()=>Navigator.pop(context),icon:const Icon(Icons.checklist),label:Text(tr(context,'Lanjut ke tugas inspeksi','Continue to inspection tasks'))),
          ],
        ],
      ))));
  }
}

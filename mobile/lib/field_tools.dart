import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';
import 'dart:ui' as ui;
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:image_picker/image_picker.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'api.dart';
import 'l10n.dart';
import 'theme.dart';

Future<Json> currentSample() async {
  if (!await Geolocator.isLocationServiceEnabled()) {
    throw const ApiError(0, 'location_disabled');
  }
  var permission = await Geolocator.checkPermission();
  if (permission == LocationPermission.denied)
    permission = await Geolocator.requestPermission();
  if (permission != LocationPermission.whileInUse &&
      permission != LocationPermission.always) {
    throw const ApiError(0, 'location_permission');
  }
  final p = await Geolocator.getCurrentPosition(
    locationSettings: const LocationSettings(
      accuracy: LocationAccuracy.high,
      timeLimit: Duration(seconds: 25),
    ),
  );
  return {
    'latitude': p.latitude,
    'longitude': p.longitude,
    'accuracy_meters': p.accuracy,
    'captured_at': p.timestamp.toUtc().toIso8601String(),
    'is_mock_location': p.isMocked,
  };
}

Future<String?> scanQr(BuildContext context, Uri base) => Navigator.of(
  context,
).push<String>(MaterialPageRoute(builder: (_) => ScannerPage(base: base)));

class ScannerPage extends StatefulWidget {
  final Uri base;
  const ScannerPage({super.key, required this.base});
  @override
  State<ScannerPage> createState() => _ScannerPageState();
}

class _ScannerPageState extends State<ScannerPage> {
  final controller = MobileScannerController(formats: [BarcodeFormat.qrCode]);
  final text = TextEditingController();
  bool accepted = false;
  String? error;
  void accept(String value) {
    if (accepted || !mounted) return;
    if (!validQr(value.trim(), widget.base)) {
      if (error == null)
        setState(
          () => error = tr(
            context,
            'QR bukan milik INSPECTRA ini.',
            'QR not for this INSPECTRA server.',
          ),
        );
      return;
    }
    accepted = true;
    Navigator.of(context).pop(value.trim());
  }

  @override
  void dispose() {
    controller.dispose();
    text.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'Pindai QR aset', 'Scan asset QR'))),
    body: SafeArea(
      child: Column(
        children: [
          Expanded(
            child: Stack(
              fit: StackFit.expand,
              children: [
                MobileScanner(
                  controller: controller,
                  onDetect: (capture) {
                    for (final barcode in capture.barcodes) {
                      final value = barcode.rawValue;
                      if (value != null && validQr(value, widget.base)) {
                        accept(value);
                        return;
                      }
                    }
                    if (capture.barcodes.isNotEmpty &&
                        error == null &&
                        mounted) {
                      setState(
                        () => error = tr(
                          context,
                          'QR tidak dikenali.',
                          'Unrecognized QR.',
                        ),
                      );
                    }
                  },
                ),
                Center(
                  child: IgnorePointer(
                    child: LayoutBuilder(
                      builder: (context, limits) {
                        final size = (limits.biggest.shortestSide * .72)
                            .clamp(60.0, 270.0)
                            .toDouble();
                        return Container(
                          width: size,
                          height: size,
                          decoration: BoxDecoration(
                            border: Border.all(color: Colors.white, width: 3),
                            borderRadius: BorderRadius.circular(24),
                          ),
                        );
                      },
                    ),
                  ),
                ),
                Positioned(
                  top: 16,
                  left: 16,
                  right: 16,
                  child: IgnorePointer(
                    child: Center(
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 8,
                        ),
                        decoration: BoxDecoration(
                          color: Corporate.navy.withAlpha(225),
                          borderRadius: BorderRadius.circular(30),
                        ),
                        child: Text(
                          tr(
                            context,
                            'Arahkan kamera ke QR aset',
                            'Point camera at asset QR',
                          ),
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
          Container(
            color: Colors.white,
            padding: const EdgeInsets.all(16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (error != null)
                  ErrorNotice(error!)
                else
                  Text(
                    tr(
                      context,
                      'Pindai label INSPECTRA atau masukkan payload QR.',
                      'Scan an INSPECTRA label or enter the QR payload.',
                    ),
                    style: const TextStyle(color: Corporate.muted),
                  ),

                const SizedBox(height: 10),
                TextField(
                  controller: text,
                  maxLength: 512,
                  autocorrect: false,
                  enableSuggestions: false,
                  decoration: InputDecoration(
                    labelText: tr(
                      context,
                      'Atau tempel isi QR',
                      'Or paste QR payload',
                    ),
                  ),
                ),
                FilledButton.icon(
                  onPressed: () => accept(text.text),
                  icon: const Icon(Icons.check),
                  label: Text(tr(context, 'Gunakan QR', 'Use QR')),
                ),
              ],
            ),
          ),
        ],
      ),
    ),
  );
}

String imageData(Uint8List bytes) {
  if (bytes.length > 5000000 || bytes.length < 12)
    throw const ApiError(0, 'image_invalid');
  String? mime;
  if (bytes[0] == 0xff && bytes[1] == 0xd8 && bytes[2] == 0xff) mime = 'jpeg';
  if (bytes[0] == 0x89 &&
      bytes[1] == 0x50 &&
      bytes[2] == 0x4e &&
      bytes[3] == 0x47)
    mime = 'png';
  if (String.fromCharCodes(bytes.take(4)) == 'RIFF' &&
      String.fromCharCodes(bytes.skip(8).take(4)) == 'WEBP')
    mime = 'webp';
  if (mime == null) throw const ApiError(0, 'image_invalid');
  return 'data:image/$mime;base64,${base64Encode(bytes)}';
}

/// Android may deliver a camera result after process death. Never assign it to a
/// different task/question. Discard camera-only temporary results on startup.
Future<void> discardLostCameraResult() async {
  try {
    final lost = await ImagePicker().retrieveLostData();
    for (final file in lost.files ?? <XFile>[]) {
      try {
        await File(file.path).delete();
      } catch (_) {}
    }
  } catch (_) {}
}

Future<String?> capturePhoto() async {
  final file = await ImagePicker().pickImage(
    source: ImageSource.camera,
    maxWidth: 1600,
    maxHeight: 1600,
    imageQuality: 85,
  );
  if (file == null) return null;
  try {
    if (await file.length() > 5000000) throw const ApiError(0, 'image_invalid');
    return imageData(await file.readAsBytes());
  } finally {
    // Camera output only; never delete a selected gallery file.
    try {
      await File(file.path).delete();
    } catch (_) {}
  }
}

Future<String?> captureSignature(BuildContext context) => showDialog<String>(
  context: context,
  builder: (_) => const SignatureDialog(),
);

class SignatureDialog extends StatefulWidget {
  const SignatureDialog({super.key});
  @override
  State<SignatureDialog> createState() => _SignatureDialogState();
}

class _SignatureDialogState extends State<SignatureDialog> {
  final List<Offset?> points = [];
  bool saving = false;
  Size canvasSize = const Size(300, 180);
  Future<void> finish() async {
    if (points.whereType<Offset>().length < 2 || saving) return;
    setState(() => saving = true);
    try {
      final recorder = ui.PictureRecorder();
      final canvas = Canvas(recorder);
      canvas.drawColor(Colors.white, BlendMode.src);
      _Ink(points).paint(canvas, canvasSize);
      final picture = recorder.endRecording();
      final image = await picture.toImage(
        canvasSize.width.ceil(),
        canvasSize.height.ceil(),
      );
      picture.dispose();
      final data = await image.toByteData(format: ui.ImageByteFormat.png);
      image.dispose();
      if (data != null && mounted)
        Navigator.pop(context, imageData(data.buffer.asUint8List()));
    } catch (e) {
      if (mounted)
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(message(context, e))));
    } finally {
      if (mounted) setState(() => saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => AlertDialog(
    title: Text(tr(context, 'Tanda tangan pemeriksa', 'Inspector signature')),
    content: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(
          tr(
            context,
            'Tanda tangani sendiri untuk pemeriksaan ini.',
            'Sign only your own inspection.',
          ),
        ),
        const SizedBox(height: 12),
        SizedBox(
          height: 180,
          width: 320,
          child: LayoutBuilder(
            builder: (context, limits) {
              canvasSize = Size(limits.maxWidth, limits.maxHeight);
              return GestureDetector(
                onPanStart: (d) => setState(() => points.add(d.localPosition)),
                onPanUpdate: (d) => setState(() => points.add(d.localPosition)),
                onPanEnd: (_) => setState(() => points.add(null)),
                child: DecoratedBox(
                  decoration: BoxDecoration(
                    color: Colors.white,
                    border: Border.all(color: Colors.blueGrey),
                  ),
                  child: CustomPaint(
                    painter: _Ink(List.of(points)),
                    size: Size.infinite,
                  ),
                ),
              );
            },
          ),
        ),
      ],
    ),
    actions: [
      TextButton(
        onPressed: saving ? null : () => Navigator.pop(context),
        child: Text(tr(context, 'Batal', 'Cancel')),
      ),
      TextButton(
        onPressed: saving ? null : () => setState(points.clear),
        child: Text(tr(context, 'Hapus', 'Clear')),
      ),
      FilledButton(
        onPressed: saving || points.whereType<Offset>().length < 2
            ? null
            : finish,
        child: Text(tr(context, 'Gunakan', 'Use')),
      ),
    ],
  );
}

class _Ink extends CustomPainter {
  final List<Offset?> points;
  _Ink(this.points);
  @override
  void paint(Canvas canvas, Size size) {
    canvas.save();
    canvas.clipRect(Offset.zero & size);
    final pen = Paint()
      ..color = Colors.black
      ..strokeWidth = 2.5
      ..strokeCap = StrokeCap.round;
    for (var i = 0; i < points.length - 1; i++) {
      final a = points[i], b = points[i + 1];
      if (a != null && b != null) canvas.drawLine(a, b, pen);
    }
    canvas.restore();
  }

  @override
  bool shouldRepaint(covariant _Ink oldDelegate) => true;
}

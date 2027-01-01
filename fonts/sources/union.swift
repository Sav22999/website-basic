// Joins the overlapping parts of every glyph into clean outlines (needs macOS 13 or later).
// Input and output: JSON, {"glyph": [["m", x, y], ["l", x, y], ["c", x1, y1, x2, y2, x, y], ["z"], ...]}
import CoreGraphics
import Foundation

let data = FileHandle.standardInput.readDataToEndOfFile()
let glyphs = try JSONSerialization.jsonObject(with: data) as! [String: [[Any]]]
var result: [String: [[Any]]] = [:]
for (name, commands) in glyphs {
    let path = CGMutablePath()
    for command in commands {
        let v = command.dropFirst().map { ($0 as! NSNumber).doubleValue }
        switch command[0] as! String {
        case "m": path.move(to: CGPoint(x: v[0], y: v[1]))
        case "l": path.addLine(to: CGPoint(x: v[0], y: v[1]))
        case "c": path.addCurve(to: CGPoint(x: v[4], y: v[5]), control1: CGPoint(x: v[0], y: v[1]), control2: CGPoint(x: v[2], y: v[3]))
        default: path.closeSubpath()
        }
    }
    var out: [[Any]] = []
    path.normalized(using: .winding).applyWithBlock { pointer in
        let p = pointer.pointee.points
        switch pointer.pointee.type {
        case .moveToPoint: out.append(["m", p[0].x, p[0].y])
        case .addLineToPoint: out.append(["l", p[0].x, p[0].y])
        case .addQuadCurveToPoint: out.append(["q", p[0].x, p[0].y, p[1].x, p[1].y])
        case .addCurveToPoint: out.append(["c", p[0].x, p[0].y, p[1].x, p[1].y, p[2].x, p[2].y])
        case .closeSubpath: out.append(["z"])
        @unknown default: break
        }
    }
    result[name] = out
}
FileHandle.standardOutput.write(try JSONSerialization.data(withJSONObject: result))
